<?php

namespace Core;

class EVCC
{
    /**
     * Custom method name for analysing calendar entry
     * @var string
     */
    public const CUSTOM_ANALYSE = 'analyseCustom';

    /**
     * Build instance, Local\EVCC if exists, otherwise Core\EVCC
     *
     * @param array $options Configuration
     */
    public static function factory(array $options): self
    {
        $ref = new \ReflectionClass(
            is_subclass_of('Local\EVCC', 'Core\EVCC') ? 'Local\EVCC' : 'Core\EVCC'
        );

        return $ref->newInstance($options);
    }

    /**
     * Class constructor
     *
     * @param array $options
     */
    final public function __construct(array $options)
    {
        $this->options = $options;

        $this->icsFile    = $options['cache-dir'] . '/evcc.ics';
        $this->eventsFile = $options['cache-dir'] . '/events.json';

        $this->ch = curl_init();
        curl_setopt($this->ch, CURLOPT_RETURNTRANSFER, 1);
    }

    final public function __destruct()
    {
        $this->ch && curl_close($this->ch);
    }

    final public function setI18N(I18N $i18n)
    {
        $this->i18n = $i18n;
    }

    /**
     * Fetch Google calendar data
     *
     * @return boolean
     */
    final public function fetch(): bool
    {
        // Force
        is_file($this->icsFile) && unlink($this->icsFile);
        is_file($this->eventsFile) && unlink($this->eventsFile);

        $ch = curl_init($this->options['calendar']['url']);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

        file_put_contents($this->icsFile, curl_exec($ch));

        return is_file($this->icsFile) && filesize($this->icsFile) > 0;
    }

    /**
     * Analyse Google calendar data
     *
     * @return array
     */
    final public function analyse(): array
    {
        if (!is_file($this->icsFile) || !filesize($this->icsFile)) {
            $this->fetch();
        }

        $ICal = new \ICal\ICal();

        $ICal->initFile($this->icsFile);

        $now    = time();
        $plans = [];

        // Custom analyser defined?
        $custom = method_exists($this, self::CUSTOM_ANALYSE);

        /** @var \ICal\Event */
        foreach ($ICal->events() as $ICalEvent) {
            $ts = strtotime($ICalEvent->dtstart);

            // Skip outdated calendar entries
            if ($ts < $now) {
                continue;
            }

            // Make string
            $ICalEvent->description = $ICalEvent->description ?: '';
            $ICalEvent->location    = $ICalEvent->location ?: '';

            // Init
            $plan = [
                'timestamp'   => $ts,
                'start'       => date('r', $ts),
                'target'      => 0,
                'strategy'    => [
                    // Defaults to late all
                    'late'         => true,
                    'continuous'   => false,
                    'precondition' => 604800
                ],
                'summary'     => $ICalEvent->summary,
                'description' => $ICalEvent->description,
                'location'    => $ICalEvent->location,
                'comment'     => [],
            ];

            if ($custom) {
                // Returns array or NULL
                $plan = call_user_func([$this, self::CUSTOM_ANALYSE], $plan);

                if (!$plan) {
                    continue;
                }
            } else {
                // Default calendar entry analysing based on defined prefix

                if (
                    // phpcs:ignore PSR2.ControlStructures.ControlStructureSpacing.SpacingAfterOpenBrace
                    !preg_match(
                        '~^' . $this->options['calendar']['summary-start'] . '(.*)~',
                        $ICalEvent->summary,
                        $matches
                    )
                ) {
                    // Event summary starts not with defined token
                    continue;
                }

                // Text after the starting token
                $summary = trim($matches[1]);

                if (preg_match('~^(\d+) *% (.*)$~', $summary, $matches)) {
                    $plan['target']  = +$matches[1];
                    $plan['summary'] = trim($matches[2]);
                } elseif (preg_match('~^(\d+) +km (.*)$~', $summary, $matches)) {
                    $plan['target'] = round(
                        $this->options['vehicle']['min-soc'] +
                            $this->options['vehicle']['consumption'] * $matches[1] /
                            $this->options['vehicle']['capacity']
                    );
                    $plan['summary'] = $matches[1] . ' km ' . trim($matches[2]);
                } else {
                    // Just "<summary-start> text ..." > 100 %
                    $plan['target']  = 100;
                    $plan['summary'] = $summary;
                }

                // Max. 100 %
                $plan['target'] = min($plan['target'], 100);

                if (preg_match(
                    '~^' . $this->options['calendar']['summary-start'] . '(.*)$~m',
                    $plan['description'],
                    $matches
                )) {
                    $description = trim(preg_replace('~[^a-z0-9. ]+~i', '', $matches[1]));
                    $description = preg_split('~ +~', $description);

                    $precondition = floatval($description[1]) * 3600;

                    $plan['strategy'] = [
                        'late'         => $precondition == 604800,
                        'continuous'   => str2bool($description[0]),
                        'precondition' => $precondition
                    ];

                    $plan['description'] = trim(str_replace($matches[0], '', $plan['description']));
                } else {
                    // hours > sec.
                    $switch = $this->options['precondition']['switch'] * 3600;

                    // Late all = 7 days
                    $precondition =
                        $plan['timestamp'] - time() > $switch ? 604800 : $this->options['precondition']['late'] * 3600;

                    // Mit möglichen Unterbrechungen bei dynamischem Tarif
                    $plan['strategy'] = [
                        'late'         => $precondition == 604800,
                        'continuous'   => $this->options['precondition']['continuous'],
                        'precondition' => $precondition
                    ];
                }
            }

            $this->checkEvent($plan, $plan['summary'], $ICalEvent->description);

            // Recalc
            $plan['start'] = date('r', $plan['timestamp']);

            // Target max. 100 %
            $plan['target'] = min($plan['target'], 100);

            $plans[] = $plan;
        }

        uasort(
            $plans,
            static function (array $a, array $b) {
                return $a['timestamp'] <=> $b['timestamp'];
            }
        );

        // Restore keys
        $plans = array_values($plans);

        file_put_contents($this->eventsFile, json_encode($plans, JSON_PRETTY_PRINT));

        return $plans;
    }

    /**
     * Send data to evcc
     *
     * @return array  Messages
     */
    final public function plan(): array
    {
        if (!is_file($this->eventsFile) || !filesize($this->eventsFile)) {
            $plans = $this->analyse();
        } else {
            $plans = json_decode(file_get_contents($this->eventsFile), true);
        }

        $plan = array_shift($plans);

        if (!$plan) {
            // No next plan found
            return [];
        }

        $vehicle = $this->options['vehicle']['db'];

        if ($plan['timestamp'] > time() + ($this->options['planning-start'] ?? 0) * 3600) {
            // Next plan found but more than allowed in the future
            return [$this->i18n->IgnoreNextPlan];
        }

        $strategy = sprintf(
            '{"continuous":%s,"precondition":%d}',
            ['false', 'true'][$plan['strategy']['continuous']],
            $plan['strategy']['precondition']
        );

        $result = array_merge(
            $this->curlPOST(
                sprintf(
                    'vehicles/%s/plan/soc/%d/%s',
                    $vehicle,
                    $plan['target'],
                    date('c', $plan['timestamp'])
                )
            ),
            $this->curlPOST(sprintf('vehicles/%s/plan/strategy', $vehicle), $strategy)
        );

        // Send phases only if loadpoint is defined
        $loadpoint = $this->options['loadpoint'] ?? null;

        if ($loadpoint && isset($loadpoint['number'])) {
            $result = array_merge(
                $result,
                $this->curlPOST(sprintf('/loadpoints/%d/phases/%d', $loadpoint['number'], $loadpoint['phases'] ?? 0))
            );
        }

        return $result;
    }

    public function getIcsFile(): string
    {
        return $this->icsFile;
    }

    // ----------------------------------------------------------------------
    // PROTECTED
    // ----------------------------------------------------------------------

    /** @var array */
    protected $options = [];

    /**
     * @var \Core\I18n
     */
    protected $i18n;

    /**
     * Only called if the summary matches the defined prefix
     *
     * Does nothing here, overwrite it in \Local\EVCC.php
     *
     * @param array  &$plan      Event
     * @param string $summary     Stripped by configured prefix
     * @param string $description Full event body
     */
    protected function checkEvent(array &$plan, string $summary, string $description): void {}

    // ----------------------------------------------------------------------
    // PRIVATE
    // ----------------------------------------------------------------------

    /**
     * Raw calendar ICS data
     * @var string
     */
    private $icsFile;

    /**
     * Analysed calendar data, filtered for plan data
     * @var string
     */
    private $eventsFile;

    /**
     * Curl handler
     * @var \CurlHandle
     */
    private $ch;

    /**
     * curl POST wrapper
     *
     * @param  string $path
     * @param  string $data
     * @return array  Messages
     */
    private function curlPOST(string $path, string $data = ''): array
    {
        return $this->curl('POST', $path, $data);
    }

    /**
     * curl DELETE wrapper
     *
     * @param  string $path
     * @param  string $data
     * @return array  Messages
     */
    private function curlDELETE(string $path, string $data = ''): array
    {
        return $this->curl('DELETE', $path, $data);
    }

    /**
     * Generic curl wrapper
     *
     * @param  string $request POST, DELETE ...
     * @param  string $path
     * @param  string $data
     * @return array  Messages
     */
    private function curl(string $request, string $path, string $data = ''): array
    {
        $url = sprintf(
            'http://%s:%s/api/%s',
            $this->options['evcc']['host'] ?? 'localhost',
            $this->options['evcc']['port'] ?? 7070,
            $path
        );

        $result = [sprintf('%-15s: %s', $request, $url)];

        // Set POST|DELETE via custom request
        curl_setopt($this->ch, CURLOPT_CUSTOMREQUEST, $request);
        curl_setopt($this->ch, CURLOPT_URL, $url);

        if ($data != '') {
            $result[] = sprintf('%-15s: %s', $request, $data);
            curl_setopt($this->ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($this->ch, CURLOPT_POSTFIELDS, $data);
        }

        $response = trim(curl_exec($this->ch));

        $result[] = 'Response [' . curl_getinfo($this->ch, CURLINFO_HTTP_CODE) . '] ' . $response;

        return $result;
    }
}

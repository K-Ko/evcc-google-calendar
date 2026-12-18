<?php

namespace Local;

/**
 * Extend EVCC handler class
 *
 * Overwrite the method if needed as you like
 */
class EVCC extends \Core\EVCC
{
    /*
        $event = [
            'timestamp' => 1798650900,
            'start'     => 'Wed, 30 Dec 2026 18:15:00 +0100',
            'target'    => 100,
            'strategy'  => [
                "late"         => true,            // Flag if strategy is "late all"
                'continuous'   => false,
                'precondition' => 604800,
            ],
            'summary'     => 'Event summary ...',  // WITHOUT leading token
            'description' => '',
            'comment'     => [],                   // For your use, shown in frontend
        ]
    */

    /**
     * Build event data from calendar entry with your custom logic.
     *
     * Implement ONLY if needed, it REPLACES the default calendar entry handling.
     *
     * Modify the blueprinted $event as you need but NOT delete any key.
     *
     * @param  array $event Event, work with $event['summary'] and $event['description']
     * @return array|null   Return modified $event if the calenar entry is relevant for evcc planning
     */
    // protected function analyseCustom(array $event)
    // {
    //     if ('event matches criteria') {
    //         // Modify $event ...
    //
    //         return $event;
    //     }
    // }
    /**
     * Only called if the summary matches the defined prefix
     *
     * @param array  &$event      Event
     * @param string $summary     Stripped by configured prefix
     * @param string $description Full event body
     */
    protected function checkEvent(array &$event, string $summary, string $description): void
    {
        // ------------------------------------------------------------------

        /**
         * Raise charging target during winter by 5 %
         */

        // $m = +date('m');
        //
        // if ($m >= 11 || $m <= 2) {
        //     // Raise by 5%
        //     $event['target'] += 5;
        //     $event['comment'][] = 'Raised 5%';
        // }

        /**
         *  Round charging target up to the next 5%
         */

        // $event['target'] = ceil($event['target'] / 5) * 5;

        /**
         * Extend precondition time during winter by 15 min.
         */

        // if (!$event['strategy']['late'] && $event['strategy']['precondition'] > 0) {
        //     $m = +date('n');

        //     if ($m >= 11 || $m <= 2) {
        //         $event['strategy']['precondition'] += 15 * 60;  // Seconds
        //         $event['comment'][] = 'Extended late charging';
        //     }
        // }

        /**
         * End charging during winter 10 min. earlier
         */

        // $m = +date('n');

        // if ($m >= 11 || $m <= 2) {
        //     $offset = -15 * 60;  // Seconds

        //     $event['timestamp'] += $offset;
        //     $event['comment'][]  = 'Late charging ' . time2str($offset, $this->i18n->TimeUnits);
        // }
    }
}

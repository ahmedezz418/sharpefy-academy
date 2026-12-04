<?php

namespace App\Services;

class OrganizationOffers
{
    public function quote(string $kind, string $plan, int $n): array
    {
        abort_unless($n > 0, 422);
        if ($kind === 'host') {
            $plans = ['start' => [0, 9], 'pro' => [1900, 6], 'plus' => [3900, 3], 'studio' => [5900, 0]];
            abort_unless(isset($plans[$plan]), 422);

            return ['cents' => $plans[$plan][0], 'commission' => $plans[$plan][1]];
        }
        abort_unless(in_array($kind, ['access', 'space'], true) && $plan === 'standard', 422);
        $tiers = $kind === 'access' ? [15 => 9900, 30 => 17900, 50 => 24900, 150 => 59900] : [50 => 4900, 100 => 7900, 250 => 15900, 500 => 27900];
        foreach ($tiers as $limit => $cents) {
            if ($n <= $limit) {
                return ['cents' => $cents, 'commission' => 0];
            }
        }

        return ['cents' => $cents + ($n - $limit) * ($kind === 'access' ? 400 : 50), 'commission' => 0];
    }
}

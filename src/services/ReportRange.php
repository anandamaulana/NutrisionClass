<?php

class ReportRange
{
    /**
     * @return array{label: string, from: string, to: string}
     */
    public static function resolve(string $period, string $month, string $year, string $dateFrom, string $dateTo): array
    {
        if ($period === 'monthly' && $month !== '') {
            $start = new DateTimeImmutable($month . '-01');
            $end = $start->modify('last day of this month');

            return [
                'label' => $start->format('F Y'),
                'from' => $start->format('Y-m-d') . ' 00:00:00',
                'to' => $end->format('Y-m-d') . ' 23:59:59',
            ];
        }

        if ($period === 'yearly' && $year !== '') {
            return [
                'label' => "Year {$year}",
                'from' => "{$year}-01-01 00:00:00",
                'to' => "{$year}-12-31 23:59:59",
            ];
        }

        if ($period === 'custom' && $dateFrom !== '' && $dateTo !== '') {
            return [
                'label' => "{$dateFrom} to {$dateTo}",
                'from' => $dateFrom . ' 00:00:00',
                'to' => $dateTo . ' 23:59:59',
            ];
        }

        return [
            'label' => 'All time',
            'from' => '1970-01-01 00:00:00',
            'to' => '2999-12-31 23:59:59',
        ];
    }
}

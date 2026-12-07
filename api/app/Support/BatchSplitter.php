<?php

namespace App\Support;

/**
 * Splits an order's breakdown into batches of one colour and one size. Every line gets at least one batch, so
 * there can be more batches than asked for; the rest go to the lines whose batches are largest.
 */
final class BatchSplitter
{
    /**
     * @param  list<array{colour_id: int, size_id: int, quantity: int}>  $lines
     * @return list<array{number: int, colour_id: int, size_id: int, quantity: int}>
     */
    public static function split(array $lines, int $count): array
    {
        $shares = array_map(fn () => 1, $lines);

        for ($spare = $count - count($lines); $spare > 0; $spare--) {
            $best = null;
            $largest = 1;

            foreach ($lines as $i => $line) {
                $size = $line['quantity'] / $shares[$i];

                if ($size > $largest) {
                    [$best, $largest] = [$i, $size];
                }
            }

            if ($best === null) {
                break; // every batch is already down to one piece
            }

            $shares[$best]++;
        }

        $batches = [];

        foreach ($lines as $i => $line) {
            for ($n = 0; $n < $shares[$i]; $n++) {
                $batches[] = [
                    'number' => count($batches) + 1,
                    'colour_id' => $line['colour_id'],
                    'size_id' => $line['size_id'],
                    'quantity' => intdiv($line['quantity'], $shares[$i]) + ($n < $line['quantity'] % $shares[$i] ? 1 : 0),
                ];
            }
        }

        return $batches;
    }
}

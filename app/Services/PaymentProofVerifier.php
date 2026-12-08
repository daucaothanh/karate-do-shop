<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessStartFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use DateTimeImmutable;
use DateTimeZone;

class PaymentProofVerifier
{
    public function verify(string $imagePath, int $amount, string|array $references): array
    {
        $process = new Process([
            config('services.tesseract.binary', 'tesseract'),
            $imagePath,
            'stdout',
            '-l',
            'eng',
            '--psm',
            '6',
        ]);
        $process->setTimeout(30);

        try {
            $process->run();
        } catch (ProcessStartFailedException | ProcessTimedOutException $exception) {
            Log::warning('Không thể khởi chạy Tesseract để kiểm tra ảnh thanh toán.', [
                'error' => $exception->getMessage(),
            ]);

            return [
                'status' => 'unavailable',
                'message' => 'Hệ thống chưa thể tự đọc ảnh nên thanh toán chưa được xác nhận. Vui lòng thử lại sau.',
            ];
        }

        if (!$process->isSuccessful()) {
            Log::warning('Tesseract không đọc được ảnh thanh toán.', [
                'exit_code' => $process->getExitCode(),
                'error' => $process->getErrorOutput(),
            ]);

            return [
                'status' => 'unavailable',
                'message' => 'Hệ thống chưa thể tự đọc ảnh nên thanh toán chưa được xác nhận. Vui lòng thử lại sau.',
            ];
        }

        return self::verifyText($process->getOutput(), $amount, $references);
    }

    public static function verifyText(string $text, int $amount, string|array $references): array
    {
        $transferAt = self::extractTransferAt($text);
        $normalizedLines = array_map(
            static fn (string $line): string => trim(preg_replace(
                '/[^A-Z0-9., ]+/',
                ' ',
                Str::ascii(Str::upper($line))
            )),
            preg_split('/\R/', $text)
        );

        $normalizedText = implode("\n", $normalizedLines);
        $referenceMatches = false;
        foreach ((array) $references as $reference) {
            $referenceWords = preg_split('/[^A-Z0-9]+/', Str::ascii(Str::upper($reference)), -1, PREG_SPLIT_NO_EMPTY);
            $referencePattern = '/(?<![A-Z0-9])' . implode('\s+', array_map(
                static fn (string $word): string => preg_quote($word, '/'),
                $referenceWords
            )) . '(?![A-Z0-9])/';

            if (preg_match($referencePattern, $normalizedText) === 1) {
                $referenceMatches = true;
                break;
            }
        }

        $amountMatches = false;
        foreach ($normalizedLines as $line) {
            if (!preg_match('/\b(VND|DONG|SO TIEN|AMOUNT)\b/', $line)) {
                continue;
            }

            preg_match_all('/(?<![A-Z0-9])\d[\d., ]*\d(?![A-Z0-9])|(?<![A-Z0-9])\d(?![A-Z0-9])/', $line, $numbers);
            foreach ($numbers[0] as $number) {
                if (preg_replace('/\D/', '', $number) === (string) $amount) {
                    $amountMatches = true;
                    break 2;
                }
            }
        }

        if ($amountMatches && $referenceMatches) {
            return [
                'status' => 'verified',
                'message' => 'Ảnh đã được đối chiếu tự động: số tiền và nội dung chuyển khoản chính xác.',
                'transfer_at' => $transferAt,
            ];
        }

        $message = !$amountMatches && !$referenceMatches
            ? 'Ảnh chưa khớp số tiền và nội dung chuyển khoản. Vui lòng kiểm tra lại và gửi ảnh mới.'
            : (!$amountMatches
                ? 'Số tiền trên ảnh không đúng hoặc không đọc được. Vui lòng kiểm tra và gửi ảnh mới.'
                : 'Nội dung chuyển khoản không đúng hoặc không đọc được. Vui lòng kiểm tra và gửi ảnh mới.');

        return [
            'status' => 'rejected',
            'message' => $message,
            'transfer_at' => $transferAt,
        ];
    }

    private static function extractTransferAt(string $text): ?string
    {
        $text = preg_replace('/\s+/u', ' ', $text);
        $patterns = [
            [
                'regex' => '/(?<!\d)(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})[,\s]+(\d{1,2}):(\d{2})(?::(\d{2}))?(?!\d)/',
                'date' => [3, 2, 1],
            ],
            [
                'regex' => '/(?<!\d)(\d{4})[\/.-](\d{1,2})[\/.-](\d{1,2})[,\s]+(\d{1,2}):(\d{2})(?::(\d{2}))?(?!\d)/',
                'date' => [1, 2, 3],
            ],
        ];

        foreach ($patterns as $pattern) {
            if (!preg_match($pattern['regex'], $text, $matches)) {
                continue;
            }

            $date = implode('-', array_map(
                static fn (int $index): string => $matches[$index],
                $pattern['date']
            ));
            $time = $matches[4] . ':' . $matches[5] . ':' . ($matches[6] ?? '00');
            $transferAt = DateTimeImmutable::createFromFormat(
                '!Y-m-d H:i:s',
                $date . ' ' . $time,
                new DateTimeZone('Asia/Ho_Chi_Minh')
            );
            $errors = DateTimeImmutable::getLastErrors();

            if ($transferAt && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $transferAt->format('Y-m-d H:i:s');
            }
        }

        return null;
    }
}

<?php

namespace Tests\Unit;

use App\Services\PaymentProofVerifier;
use PHPUnit\Framework\TestCase;

class PaymentProofVerifierTest extends TestCase
{
    public function test_it_accepts_a_receipt_with_the_expected_amount_and_reference()
    {
        $result = PaymentProofVerifier::verifyText(
            "Chuyen tien thanh cong\n31,000 VND\nNoi dung KARATE 31000",
            31000,
            'KARATE 31000'
        );

        $this->assertSame('verified', $result['status']);
    }

    public function test_it_extracts_the_transfer_date_and_time_from_a_receipt()
    {
        $result = PaymentProofVerifier::verifyText(
            "Chuyen tien thanh cong\n31,000 VND\n05/12/2026 10:16 • 940K26C06TBZLYHY\nKARATE 31000",
            31000,
            'KARATE 31000'
        );

        $this->assertSame('verified', $result['status']);
        $this->assertSame('2026-12-05 10:16:00', $result['transfer_at']);
    }

    public function test_it_does_not_extract_an_invalid_transfer_date()
    {
        $result = PaymentProofVerifier::verifyText(
            "31,000 VND\n31/02/2026 10:16\nKARATE 31000",
            31000,
            'KARATE 31000'
        );

        $this->assertNull($result['transfer_at']);
    }

    public function test_it_accepts_either_reference_used_by_the_checkout_or_order_page()
    {
        $result = PaymentProofVerifier::verifyText(
            "31,000 VND\nNoi dung KARATE 31000",
            31000,
            ['KARATE 31000', 'KARATE DH12']
        );

        $this->assertSame('verified', $result['status']);
    }

    public function test_it_accepts_an_order_specific_random_transfer_reference()
    {
        $result = PaymentProofVerifier::verifyText(
            "31,000 VND\nNoi dung KARATE 31000 48276193",
            31000,
            'KARATE 31000 48276193'
        );

        $this->assertSame('verified', $result['status']);
    }

    public function test_it_rejects_a_reused_amount_only_reference_for_a_new_order()
    {
        $result = PaymentProofVerifier::verifyText(
            "31,000 VND\nNoi dung KARATE 31000",
            31000,
            'KARATE 31000 48276193'
        );

        $this->assertSame('rejected', $result['status']);
    }

    public function test_it_rejects_a_different_random_suffix_for_the_same_amount()
    {
        $result = PaymentProofVerifier::verifyText(
            "31,000 VND\nNoi dung KARATE 31000 48276194",
            31000,
            'KARATE 31000 48276193'
        );

        $this->assertSame('rejected', $result['status']);
    }

    public function test_it_rejects_a_receipt_with_the_wrong_amount()
    {
        $result = PaymentProofVerifier::verifyText(
            "31,000 VND\nNoi dung KARATE 31000",
            32000,
            'KARATE 32000'
        );

        $this->assertSame('rejected', $result['status']);
        $this->assertStringContainsString('số tiền', $result['message']);
    }

    public function test_it_rejects_a_receipt_with_the_wrong_transfer_reference()
    {
        $result = PaymentProofVerifier::verifyText(
            "31,000 VND\nNoi dung KARATE 31000",
            31000,
            'KARATE DH12'
        );

        $this->assertSame('rejected', $result['status']);
        $this->assertStringContainsString('Nội dung', $result['message']);
    }

    public function test_it_does_not_accept_an_amount_that_only_contains_the_expected_digits()
    {
        $result = PaymentProofVerifier::verifyText(
            "131,000 VND\nNoi dung KARATE 31000",
            31000,
            'KARATE 31000'
        );

        $this->assertSame('rejected', $result['status']);
        $this->assertStringContainsString('Số tiền', $result['message']);
    }

    public function test_it_does_not_treat_the_transfer_reference_as_proof_of_the_amount()
    {
        $result = PaymentProofVerifier::verifyText(
            "Noi dung KARATE 31000\nChuyen tien thanh cong",
            31000,
            'KARATE 31000'
        );

        $this->assertSame('rejected', $result['status']);
        $this->assertStringContainsString('Số tiền', $result['message']);
    }
}

<?php
function formatRupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function daysUntil(string $date): int
{
    $today  = new DateTimeImmutable('today');
    $target = new DateTimeImmutable($date);
    return (int)$today->diff($target)->format('%r%a');
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
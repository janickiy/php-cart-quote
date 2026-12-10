<?php

declare(strict_types=1);

use Shop\Application\CartQuoteService;
use Shop\Application\QuoteRequest;
use Shop\Application\RequestException;
use Shop\Domain\Catalog;
use Shop\Domain\CatalogRepository;

require __DIR__ . '/../vendor/autoload.php';

function assertSame(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(sprintf(
            '%s: expected %s, got %s',
            $label,
            var_export($expected, true),
            var_export($actual, true),
        ));
    }
}

function assertRequestError(string $expectedCode, callable $operation): void
{
    try {
        $operation();
    } catch (RequestException $error) {
        assertSame($expectedCode, $error->errorCode, 'Request error code');
        return;
    }

    throw new RuntimeException("Expected request error $expectedCode");
}

function makeRequest(array $items, array $options = []): QuoteRequest
{
    $lines = [];
    foreach ($items as $productId => $quantity) {
        $lines[] = ['productId' => $productId, 'quantity' => $quantity];
    }

    return QuoteRequest::fromJson(json_encode(['items' => $lines] + $options, JSON_THROW_ON_ERROR));
}

function makeService(array $catalog): CartQuoteService
{
    $repository = new class (Catalog::fromArray($catalog)) implements CatalogRepository {
        /**
         * Сохраняет каталог в памяти на время теста.
         *
         * @param Catalog $catalog Снимок каталога с данными тестового сценария.
         */
        public function __construct(private readonly Catalog $catalog)
        {
        }

        /**
         * Возвращает сервису заранее подготовленные данные для расчёта.
         *
         * @return Catalog Снимок каталога, переданный в конструктор тестового репозитория.
         */
        public function load(): Catalog
        {
            return $this->catalog;
        }
    };

    return new CartQuoteService($repository);
}

$catalog = json_decode(
    file_get_contents(__DIR__ . '/../data/catalog.json'),
    true,
    flags: JSON_THROW_ON_ERROR,
);
$service = makeService($catalog);
$now = new DateTimeImmutable('2026-12-10T12:00:00+03:00');
$tests = [];

$tests['catalog entities preserve the public catalog data'] = static function () use ($catalog): void {
    assertSame($catalog, Catalog::fromArray($catalog)->toArray(), 'Catalog round trip');
};

$tests['maximum category discount and multi-level inheritance'] = static function () use (
    $service,
    $catalog,
    $now,
): void {
    $result = $service->quote(makeRequest(['whey' => 1]), $now);
    assertSame(15, $result['items'][0]['discounts']['categoryPercent'], 'Best visible promotion');
    assertSame(2117, $result['items'][0]['unitPrice'], 'Half ruble rounds up');
    assertSame(['code' => null, 'status' => 'not_provided', 'percent' => 0], $result['promoCode'], 'No promo code');

    $catalog['categories']['hidden-intermediate'] = [
        'parentId' => 'protein',
        'hidden' => true,
        'promotions' => [['percent' => 90, 'startsOn' => '2026-12-01', 'endsOn' => '2026-12-31']],
    ];
    $catalog['products']['whey']['categories'] = ['hidden-intermediate'];
    $result = makeService($catalog)->quote(makeRequest(['whey' => 1]), $now);
    assertSame(10, $result['items'][0]['discounts']['categoryPercent'], 'Visible grandparent of a hidden category');
    assertSame(2241, $result['subtotal'], 'Inherited discount');
};

$tests['discounts stack and the final unit price is rounded once'] = static function () use ($service, $now): void {
    $request = makeRequest(
        ['whey' => 2, 'creatine' => 1, 'tshirt' => 1],
        ['registered' => true, 'promoCode' => '  wiNter10  '],
    );
    $result = $service->quote($request, $now);

    assertSame('RUB', $result['currency'], 'Currency');
    assertSame('2026-12-10', $result['date'], 'Store date');
    assertSame(['code' => 'WINTER10', 'status' => 'applied', 'percent' => 10], $result['promoCode'], 'Promo code');
    assertSame(7016, $result['subtotalBeforePromo'], 'Subtotal before promo code');
    assertSame([1810, 993, 1701], array_column($result['items'], 'unitPrice'), 'Final unit prices');
    assertSame([3620, 993, 1701], array_column($result['items'], 'lineTotal'), 'Final line prices');
    assertSame(
        ['registeredPercent' => 5, 'categoryPercent' => 15, 'promoPercent' => 10],
        $result['items'][0]['discounts'],
        'Whey discounts',
    );
    assertSame(6314, $result['subtotal'], 'Subtotal');
    assertSame(0, $result['delivery']['price'], 'Free standard delivery');
    assertSame('shaker', $result['gift']['productId'], 'Gift SKU');
    assertSame(0, $result['gift']['lineTotal'], 'Gift line total');
    assertSame(6314, $result['total'], 'Total');
    assertSame(['nutrition' => 4613, 'merch' => 1701], array_column($result['payments'], 'amount', 'sellerId'), 'Payments');
};

$tests['dates are inclusive in Moscow'] = static function () use ($service): void {
    $request = makeRequest(['whey' => 2], ['promoCode' => 'WINTER10']);
    $cases = [
        ['2026-11-30T20:59:59Z', '2026-11-30', 0, 'inactive'],
        ['2026-11-30T21:00:00Z', '2026-12-01', 15, 'applied'],
        ['2026-12-31T20:59:59Z', '2026-12-31', 15, 'applied'],
        ['2026-12-31T21:00:00Z', '2027-01-01', 0, 'inactive'],
    ];

    foreach ($cases as [$utc, $date, $categoryPercent, $promoStatus]) {
        $result = $service->quote($request, new DateTimeImmutable($utc));
        assertSame($date, $result['date'], "Moscow date at $utc");
        assertSame($categoryPercent, $result['items'][0]['discounts']['categoryPercent'], "Category promo at $utc");
        assertSame($promoStatus, $result['promoCode']['status'], "Promo code at $utc");
    }
};

$tests['promo minimum uses the discounted subtotal before the code'] = static function () use ($service, $catalog, $now): void {
    $request = makeRequest(['whey' => 1, 'tshirt' => 1], ['registered' => true, 'promoCode' => 'WINTER10']);
    $result = $service->quote($request, $now);
    assertSame(3902, $result['subtotalBeforePromo'], 'Discounted subtotal below minimum');
    assertSame(3902, $result['subtotal'], 'Code does not change subtotal');
    assertSame('minimum_not_met', $result['promoCode']['status'], 'Minimum result');

    $catalog['products']['tshirt']['price'] = 4000;
    $request = makeRequest(['tshirt' => 1], ['promoCode' => 'WINTER10']);
    $result = makeService($catalog)->quote($request, $now);
    assertSame('applied', $result['promoCode']['status'], 'Exact minimum qualifies');
    assertSame(3600, $result['subtotal'], 'Subtotal at exact minimum');
};

$tests['a code without a minimum works for a small cart and an unknown code is reported'] = static function () use ($service, $now): void {
    $result = $service->quote(makeRequest(['shaker' => 1], ['promoCode' => 'HELLO7']), $now);
    assertSame('applied', $result['promoCode']['status'], 'No minimum');
    assertSame(456, $result['subtotal'], 'Discounted small subtotal');
    assertSame(['nutrition' => 0, 'merch' => 806], array_column($result['payments'], 'amount', 'sellerId'), 'Zero payment included');

    $result = $service->quote(makeRequest(['shaker' => 1], ['promoCode' => 'MISSING']), $now);
    assertSame(['code' => 'MISSING', 'status' => 'unknown', 'percent' => 0], $result['promoCode'], 'Unknown code');
    assertSame(490, $result['subtotal'], 'Unknown code leaves the price intact');
};

$tests['reward threshold uses the final merchandise subtotal and express is paid'] = static function () use ($catalog, $now): void {
    $catalog['products']['tshirt']['price'] = 5000;
    $service = makeService($catalog);
    $standard = $service->quote(makeRequest(['tshirt' => 1]), $now);
    $express = $service->quote(makeRequest(['tshirt' => 1], ['delivery' => 'express']), $now);
    assertSame(0, $standard['delivery']['price'], 'Standard delivery at threshold');
    assertSame(690, $express['delivery']['price'], 'Express delivery at threshold');
    assertSame(1, $standard['gift']['quantity'], 'One gift per order');
    assertSame($standard['gift'], $express['gift'], 'Express order receives same gift');
    assertSame(5690, $express['total'], 'Express order total');
    assertSame(5690, array_sum(array_column($express['payments'], 'amount')), 'Express payment reconciliation');

    $catalog['products']['tshirt']['price'] = 5300;
    $request = makeRequest(['tshirt' => 1], ['promoCode' => 'WINTER10']);
    $result = makeService($catalog)->quote($request, $now);
    assertSame(4770, $result['subtotal'], 'Merchandise subtotal below threshold');
    assertSame(null, $result['gift'], 'Subtotal below threshold has no gift');
    assertSame(['method' => 'standard', 'price' => 350, 'sellerId' => 'merch'], $result['delivery'], 'Standard delivery is charged');
    assertSame(5120, $result['total'], 'Delivery does not count towards threshold');
};

$tests['request defaults and repeated lines'] = static function () use ($service, $now): void {
    $request = QuoteRequest::fromJson(<<<'JSON'
        {
            "items": [
                {"productId": "creatine", "quantity": 2},
                {"productId": "shaker", "quantity": 1},
                {"productId": "creatine", "quantity": 1}
            ],
            "promoCode": "  "
        }
        JSON);
    $result = $service->quote($request, $now);
    assertSame(['creatine', 'shaker'], array_column($result['items'], 'productId'), 'First-seen order');
    assertSame([3, 1], array_column($result['items'], 'quantity'), 'Aggregated quantities');
    assertSame(1161, $result['items'][0]['unitPrice'], 'Guest gets only category discount');
    assertSame('standard', $result['delivery']['method'], 'Default delivery');
    assertSame('not_provided', $result['promoCode']['status'], 'Blank code');
    assertSame(['nutrition' => 3483, 'merch' => 840], array_column($result['payments'], 'amount', 'sellerId'), 'Delivery goes to merch seller');

    $result = $service->quote(makeRequest(['shaker' => 999]), $now);
    assertSame(999, $result['items'][0]['quantity'], 'Maximum quantity is allowed');
};

$tests['malformed requests and unknown product'] = static function () use ($service, $now): void {
    assertRequestError('invalid_json', static fn () => QuoteRequest::fromJson('{'));

    $invalidBodies = [
        'null',
        '[]',
        '{}',
        '{"items":[]}',
        '{"items":{"productId":"whey","quantity":1}}',
        '{"items":[{"quantity":1}]}',
        '{"items":[{"productId":"whey","quantity":"1"}]}',
        '{"items":[{"productId":"whey","quantity":0}]}',
        '{"items":[{"productId":"whey","quantity":1.0}]}',
        '{"items":[{"productId":"whey","quantity":1000}]}',
        '{"items":[{"productId":"whey","quantity":999},{"productId":"whey","quantity":1}]}',
        '{"items":[{"productId":"whey","quantity":1}],"registered":"false"}',
        '{"items":[{"productId":"whey","quantity":1}],"delivery":"pickup"}',
        '{"items":[{"productId":"whey","quantity":1}],"promoCode":10}',
        json_encode(['items' => array_fill(0, 101, ['productId' => 'whey', 'quantity' => 1])], JSON_THROW_ON_ERROR),
    ];

    foreach ($invalidBodies as $body) {
        assertRequestError('invalid_request', static fn () => QuoteRequest::fromJson($body));
    }
    assertRequestError('unknown_product', static fn () => $service->quote(makeRequest(['invalid-sku' => 1]), $now));
};

$failed = 0;
foreach ($tests as $name => $run) {
    try {
        $run();
        fwrite(STDOUT, "PASS $name\n");
    } catch (Throwable $error) {
        ++$failed;
        fwrite(STDERR, "FAIL $name\n{$error->getMessage()}\n");
    }
}

fwrite(STDOUT, sprintf("%d passed, %d failed\n", count($tests) - $failed, $failed));
exit($failed === 0 ? 0 : 1);

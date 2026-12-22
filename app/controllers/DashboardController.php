<?php
declare(strict_types=1);

final class DashboardController
{
    public function __construct(private StockModel $stockModel)
    {
    }

    public function handle(): array
    {
        $overview = $this->stockModel->overview();

        $reorderItems = array_values(array_filter(
            $overview,
            static fn(array $item): bool =>
                (float) $item['quantity'] <= (float) $item['minimum_stock']
        ));

        return [
            'indicators' => $this->stockModel->indicators(),
            'reorderItems' => $reorderItems,
            'recentMovements' => $this->stockModel->movements(8),
        ];
    }
}

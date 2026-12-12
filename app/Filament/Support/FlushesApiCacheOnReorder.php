<?php

namespace App\Filament\Support;

/**
 * For list pages and relation managers with drag-and-drop ordering.
 *
 * Filament saves the new order with a query update (no model events),
 * so the API cache of the table's model is cleared here. The model must
 * provide a static flushApiCache() method.
 */
trait FlushesApiCacheOnReorder
{
    public function reorderTable(array $order, int|string|null $draggedRecordKey = null): void
    {
        parent::reorderTable($order, $draggedRecordKey);

        $this->getTable()->getModel()::flushApiCache();
    }
}

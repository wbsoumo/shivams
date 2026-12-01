<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SiteSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;

class OrderPdfService
{
    /**
     * Generate and save the PDF for an order, returning its relative storage path.
     */
    public function generateAndSave(Order $order): string
    {
        $order->loadMissing('items.product.category', 'user');
        $settings = SiteSetting::getAllCached();

        $pdf = Pdf::loadView('pdf.order', [
            'order' => $order,
            'settings' => $settings,
        ])->setPaper('a4', 'portrait');

        $directory = storage_path('app/orders');
        if (! File::exists($directory)) {
            File::makeDirectory($directory, 0775, true);
        }

        $relativePath = 'orders/'.$order->order_number.'.pdf';
        $fullPath = storage_path('app/'.$relativePath);
        File::put($fullPath, $pdf->output());

        if ($order->pdf_path !== $relativePath) {
            $order->update(['pdf_path' => $relativePath]);
        }

        return $relativePath;
    }

    /**
     * Return absolute path to an order PDF, generating it if missing.
     */
    public function ensurePdfExists(Order $order): string
    {
        $relativePath = $order->pdf_path ?: 'orders/'.$order->order_number.'.pdf';
        $fullPath = storage_path('app/'.$relativePath);

        if (! File::exists($fullPath)) {
            $relativePath = $this->generateAndSave($order);
            $fullPath = storage_path('app/'.$relativePath);
        }

        return $fullPath;
    }
}

<?php

namespace Addons\Usoms\Http\Controllers;

use App\Http\Controllers\Controller;
use Addons\Usoms\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    protected $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    public function index()
    {
        $salesStats = $this->reportService->getSalesAnalytics();
        $courierStats = $this->reportService->getCourierAnalytics();
        $stockStats = $this->reportService->getStockAnalytics();
        $securityStats = $this->reportService->getSecurityAnalytics();
        $trendData = $this->reportService->getDailyTrend();
        
        $paymentStats = $this->reportService->getPaymentAnalytics();
        $cityStats = $this->reportService->getCityAnalytics();
        $customerStats = $this->reportService->getCustomerInsights();
        
        $categoryStats = $this->reportService->getCategoryAnalytics();
        $heatmapStats = $this->reportService->getSalesHeatmap();
        $damageStats = $this->reportService->getDamageStats();
        $stockActivity = $this->reportService->getStockActivity();

        return view('usoms::reports.index', compact(
            'salesStats', 'courierStats', 'stockStats', 'securityStats', 
            'trendData', 'paymentStats', 'cityStats', 'customerStats', 
            'categoryStats', 'heatmapStats', 'damageStats', 'stockActivity'
        ));
    }

    // Placeholders for AJAX fetch methods if charts need dynamic loading
    public function getSalesData(Request $request)
    {
        // Implementation for date-range filtered JSON
    }
}

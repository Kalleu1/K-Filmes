<?php

namespace App\Http\Controllers;

use App\Services\EstatisticasService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EstatisticasController extends Controller
{
    public function index(Request $request, EstatisticasService $estatisticasService): View
    {
        $userId = Auth::id();
        $availableYears = $estatisticasService->getAvailableYears($userId);

        $yearParam = $request->query('ano');
        $selectedYear = (is_string($yearParam) && ctype_digit($yearParam))
            ? (int) $yearParam
            : null;

        if ($selectedYear !== null && !in_array($selectedYear, $availableYears, true)) {
            $selectedYear = null;
        }

        $stats = $estatisticasService->getStats($userId, $selectedYear);

        return view('pages.estatisticas', compact('stats', 'availableYears', 'selectedYear'));
    }
}

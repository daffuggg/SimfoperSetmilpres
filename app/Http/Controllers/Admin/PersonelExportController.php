<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exports\PersonelCountExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;

class PersonelExportController extends Controller
{
    /**
     * Menampilkan halaman form export
     */
    public function index()
    {
        return view('admin.export.personel-count');
    }

    /**
     * Handle export data personel ke Excel
     */
    public function exportPersonelCount(Request $request)
    {
        // Validasi input
        $request->validate([
            'matra' => 'required|array|min:1',
            'matra.*' => 'required|in:all,tni,tni_ad,tni_au,tni_al'
        ]);

        try {
            $matra = $request->matra;
            $query = DB::table('personel')
                      ->select('pangkat', DB::raw('COUNT(*) as jumlah'))
                      ->groupBy('pangkat');

            // Filter berdasarkan matra yang dipilih
            if (in_array('all', $matra)) {
                // Jika "Seluruh TNI-POLRI" dipilih, tidak perlu filter tambahan
            } elseif (in_array('tni', $matra)) {
                // Jika "Seluruh TNI" dipilih
                $query->where('jenis', 'TNI');
            } else {
                // Filter berdasarkan matra spesifik
                $conditions = [];
                foreach ($matra as $m) {
                    switch ($m) {
                        case 'tni_ad':
                            $conditions[] = ['matra', '=', 'AD'];
                            break;
                        case 'tni_au':
                            $conditions[] = ['matra', '=', 'AU'];
                            break;
                        case 'tni_al':
                            $conditions[] = ['matra', '=', 'AL'];
                            break;
                    }
                }
                if (!empty($conditions)) {
                    $query->where(function($q) use ($conditions) {
                        foreach ($conditions as $condition) {
                            $q->orWhere([$condition]);
                        }
                    });
                }
            }

            // Ambil data
            $data = $query->orderBy('pangkat')->get();

            // Generate nama file
            $filename = 'Data_Jumlah_Personel_' . date('Y-m-d_His') . '.xlsx';

            // Export ke Excel
            return Excel::download(new PersonelCountExport($data), $filename);

        } catch (\Exception $e) {
            return back()->with('error', 'Terjadi kesalahan saat mengexport data: ' . $e->getMessage());
        }
    }
}
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // ...existing methods...

    /**
     * Display the personnel distribution page
     */
    public function distribusiPersonel()
    {
        // Anda dapat menambahkan data yang perlu ditampilkan di halaman ini
        // Misalnya, jumlah personel per kategori
        $totalTniAd = DB::table('personnel')
            ->where('matra', 'TNI AD')
            ->where('status_kepegawaian', 'Aktif')
            ->count();
            
        $totalTniAu = DB::table('personnel')
            ->where('matra', 'TNI AU')
            ->where('status_kepegawaian', 'Aktif')
            ->count();
            
        $totalTniAl = DB::table('personnel')
            ->where('matra', 'TNI AL')
            ->where('status_kepegawaian', 'Aktif')
            ->count();
            
        $totalPolri = DB::table('personnel')
            ->where('matra', 'POLRI')
            ->where('status_kepegawaian', 'Aktif')
            ->count();
            
        return view('admin.dashboard.distribusi-personel', compact('totalTniAd', 'totalTniAu', 'totalTniAl', 'totalPolri'));
    }

    /**
     * Export personel data to CSV
     */
    public function exportPersonelExcel(Request $request)
    {
        $jenis = $request->input('jenis', []);
        
        if (empty($jenis)) {
            return redirect()->back()->with('error', 'Pilih minimal satu jenis personel untuk di-export');
        }

        // Daftar pangkat TNI dengan urutan yang benar
        $pangkat_tni = [
            'Jenderal Besar', 'Jenderal', 'Letnan Jenderal', 'Mayor Jenderal', 'Brigadir Jenderal',
            'Kolonel', 'Letnan Kolonel', 'Mayor', 'Kapten', 'Letnan Satu', 'Letnan Dua',
            'Pembantu Letnan Satu', 'Sersan Mayor', 'Sersan Kepala', 'Sersan Satu', 'Sersan Dua',
            'Kopral Kepala', 'Kopral Satu', 'Kopral Dua', 'Prada', 'Tamtama'
        ];
        
        // Daftar pangkat POLRI dengan urutan yang benar
        $pangkat_polri = [
            'Jenderal Polisi', 'Komisaris Jenderal Polisi', 'Inspektur Jenderal Polisi', 'Brigadir Jenderal Polisi',
            'Komisaris Besar Polisi', 'Komisaris Polisi', 'Ajun Komisaris Besar Polisi', 'Ajun Komisaris Polisi',
            'Inspektur Polisi Satu', 'Inspektur Polisi Dua', 'Ajun Inspektur Polisi Satu', 'Ajun Inspektur Polisi Dua',
            'Brigadir Polisi Kepala', 'Brigadir Polisi', 'Ajun Brigadir Polisi'
        ];
        
        try {
            // Buat query dasar ke tabel personnel (sesuai struktur database)
            $query = DB::table('personnel')->where('status_kepegawaian', 'Aktif');
            
            // Tentukan pangkat yang akan ditampilkan
            $pangkat_to_display = [];
            
            // Filter berdasarkan pilihan user
            if (in_array('seluruh', $jenis)) {
                // Jika pilih semua personel
                $pangkat_to_display = array_merge($pangkat_tni, $pangkat_polri);
            } else {
                // Filter berdasarkan kategori TNI
                $tni_selected = false;
                
                if (in_array('tni', $jenis)) {
                    $tni_selected = true;
                    $query->where(function($q) {
                        $q->where('matra', 'TNI AD')
                          ->orWhere('matra', 'TNI AU')
                          ->orWhere('matra', 'TNI AL');
                    });
                } else {
                    // Filter TNI AD, AU, AL individu
                    $conditions = [];
                    
                    if (in_array('tni_ad', $jenis)) {
                        $tni_selected = true;
                        $conditions[] = ['matra', 'TNI AD'];
                    }
                    
                    if (in_array('tni_au', $jenis)) {
                        $tni_selected = true;
                        $conditions[] = ['matra', 'TNI AU'];
                    }
                    
                    if (in_array('tni_al', $jenis)) {
                        $tni_selected = true;
                        $conditions[] = ['matra', 'TNI AL'];
                    }
                    
                    if (!empty($conditions)) {
                        $query->where(function($q) use ($conditions) {
                            foreach ($conditions as $index => $condition) {
                                if ($index === 0) {
                                    $q->where('matra', $condition[1]);
                                } else {
                                    $q->orWhere('matra', $condition[1]);
                                }
                            }
                        });
                    }
                }
                
                // Tambahkan pangkat TNI jika ada kategori TNI yang dipilih
                if ($tni_selected) {
                    $pangkat_to_display = array_merge($pangkat_to_display, $pangkat_tni);
                }
                
                // Filter POLRI
                if (in_array('polri', $jenis)) {
                    $pangkat_to_display = array_merge($pangkat_to_display, $pangkat_polri);
                    
                    if ($tni_selected) {
                        $query->orWhere('matra', 'POLRI');
                    } else {
                        $query->where('matra', 'POLRI');
                    }
                }
            }
            
            // Ambil data personel
            $personel = $query->get();
            
            // Siapkan data untuk export
            $data = [];
            foreach ($pangkat_to_display as $pangkat) {
                $jumlah = $personel->where('pangkat', $pangkat)->count();
                $data[] = [$pangkat, $jumlah];
            }

            // Total
            $data[] = ['TOTAL', $personel->count()];
            
            // Set headers untuk download
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="Distribusi_Personel_'.date('YmdHis').'.csv"',
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0'
            ];
            
            // Buat callback untuk generate CSV
            $callback = function() use ($data) {
                $file = fopen('php://output', 'w');
                
                // Header CSV
                fputcsv($file, ['DISTRIBUSI PERSONEL']);
                fputcsv($file, []); // baris kosong
                fputcsv($file, ['PANGKAT', 'JUMLAH PERSONEL']);
                
                // Isi data
                foreach ($data as $row) {
                    fputcsv($file, $row);
                }
                
                fclose($file);
            };
            
            return response()->stream($callback, 200, $headers);
            
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Display the personnel export page
     */
    public function exportPersonelPage()
    {
        return view('admin.export-personel');
    }

    /**
     * Helper to translate jenis to readable names
     */
    private function translateJenis($jenis)
    {
        $translations = [
            'tni_ad' => 'Personel TNI AD',
            'tni_au' => 'Personel TNI AU',
            'tni_al' => 'Personel TNI AL',
            'tni' => 'Seluruh Personel TNI',
            'polri' => 'Personel POLRI',
            'seluruh' => 'Seluruh Personel'
        ];
        
        $result = [];
        foreach ($jenis as $j) {
            if (isset($translations[$j])) {
                $result[] = $translations[$j];
            }
        }
        
        return $result;
    }

    /**
     * Clear application cache
     */
    public function clearCache()
    {
        // Clear route cache
        if (file_exists(base_path('bootstrap/cache/routes.php'))) {
            @unlink(base_path('bootstrap/cache/routes.php'));
        }
        
        // Clear view cache
        $viewCache = storage_path('framework/views');
        $files = glob($viewCache . '/*');
        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        
        // Clear app cache
        $appCache = storage_path('framework/cache/data');
        $files = glob($appCache . '/*');
        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        
        return redirect()->back()->with('success', 'Cache cleared successfully');
    }

    // ...existing methods...
}
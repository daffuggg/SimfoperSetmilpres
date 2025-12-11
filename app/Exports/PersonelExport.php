<?php

namespace App\Exports;

use App\Models\Personel;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PersonelExport implements FromCollection, WithHeadings, WithStyles
{
    protected $jenis;

    public function __construct(array $jenis)
    {
        $this->jenis = $jenis;
    }

    public function collection()
    {
        // Daftar pangkat TNI
        $pangkat_tni = [
            'Jenderal Besar', 'Jenderal', 'Letnan Jenderal', 'Mayor Jenderal', 'Brigadir Jenderal',
            'Kolonel', 'Letnan Kolonel', 'Mayor', 'Kapten', 'Letnan Satu', 'Letnan Dua',
            'Pembantu Letnan Satu', 'Sersan Mayor', 'Sersan Kepala', 'Sersan Satu', 'Sersan Dua',
            'Kopral Kepala', 'Kopral Satu', 'Kopral Dua', 'Prada', 'Tamtama'
        ];
        
        // Daftar pangkat POLRI
        $pangkat_polri = [
            'Jenderal Polisi', 'Komisaris Jenderal Polisi', 'Inspektur Jenderal Polisi', 'Brigadir Jenderal Polisi',
            'Komisaris Besar Polisi', 'Komisaris Polisi', 'Ajun Komisaris Besar Polisi', 'Ajun Komisaris Polisi',
            'Inspektur Polisi Satu', 'Inspektur Polisi Dua', 'Ajun Inspektur Polisi Satu', 'Ajun Inspektur Polisi Dua',
            'Brigadir Polisi Kepala', 'Brigadir Polisi', 'Ajun Brigadir Polisi'
        ];
        
        // Query data sesuai pilihan
        $query = Personel::query();
        
        if (in_array('seluruh', $this->jenis)) {
            $pangkat_list = array_merge($pangkat_tni, $pangkat_polri);
        } elseif (in_array('tni', $this->jenis)) {
            $query->whereIn('kesatuan', ['TNI AD', 'TNI AU', 'TNI AL']);
            $pangkat_list = $pangkat_tni;
        } elseif (in_array('polri', $this->jenis) && !in_array('tni_ad', $this->jenis) && !in_array('tni_au', $this->jenis) && !in_array('tni_al', $this->jenis)) {
            $query->where('kesatuan', 'POLRI');
            $pangkat_list = $pangkat_polri;
        } else {
            $kesatuan = [];
            
            if (in_array('tni_ad', $this->jenis)) {
                $kesatuan[] = 'TNI AD';
            }
            
            if (in_array('tni_au', $this->jenis)) {
                $kesatuan[] = 'TNI AU';
            }
            
            if (in_array('tni_al', $this->jenis)) {
                $kesatuan[] = 'TNI AL';
            }
            
            if (in_array('polri', $this->jenis)) {
                $kesatuan[] = 'POLRI';
                $pangkat_list = array_merge($pangkat_tni, $pangkat_polri);
            } else {
                $pangkat_list = $pangkat_tni;
            }
            
            if (!empty($kesatuan)) {
                $query->whereIn('kesatuan', $kesatuan);
            }
        }
        
        $personel = $query->get();
        
        // Hitung jumlah personil per pangkat
        $data = collect();
        foreach ($pangkat_list as $pangkat) {
            $jumlah = $personel->where('pangkat', $pangkat)->count();
            $data->push([
                'pangkat' => $pangkat,
                'jumlah' => $jumlah
            ]);
        }
        
        return $data;
    }
    
    public function headings(): array
    {
        return [
            'Pangkat',
            'Jumlah Personil'
        ];
    }
    
    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

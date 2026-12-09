<?php

namespace Tests\Feature;

use App\Services\QuestionCsvParser;
use Tests\TestCase;

class ImporCsvFormatGuruTest extends TestCase
{
    public function test_format_kolom_dari_guru_langsung_diterima(): void
    {
        $csv = "Mata_Pelajaran,Bagian,No_Soal,Pertanyaan,Opsi_A,Opsi_B,Opsi_C,Opsi_D,Jawaban_Benar,Teks_Jawaban_Benar,Opsi_Salah,Pembahasan\n"
            . "Matematika,Poin A,1,\"Berapa 2 + 2?\",3,4,5,6,b,4,\"a, c, d\",2 + 2 = 4\n"
            . "Matematika,Poin A,2,\"Ibu kota?\nPilih satu.\",Bandung,Jakarta,,,B,Jakarta,a,-\n";

        $hasil = (new QuestionCsvParser())->parseString($csv);

        $this->assertSame([], $hasil['errors']);
        $this->assertCount(2, $hasil['questions']);
        $this->assertSame("Ibu kota?\nPilih satu.", $hasil['questions'][1]['prompt']);
        $this->assertSame(['3', '4', '5', '6'], array_column($hasil['questions'][0]['options'], 'text'));
        $this->assertSame([false, true, false, false], array_column($hasil['questions'][0]['options'], 'is_correct'));
        $this->assertSame(1, $hasil['questions'][0]['points']);
    }

    public function test_format_standar_dan_kolom_bobot_tetap_jalan(): void
    {
        $hasil = (new QuestionCsvParser())->parseString("SOAL;A;B;Kunci Jawaban;Bobot\nSatu;x;y;A;4\n");

        $this->assertSame([], $hasil['errors']);
        $this->assertSame(4, $hasil['questions'][0]['points']);
        $this->assertTrue($hasil['questions'][0]['options'][0]['is_correct']);
    }
}

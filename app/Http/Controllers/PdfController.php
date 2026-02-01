<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;

class PdfController extends Controller
{
    public function certificat()
    {
        $client = [
            'nom' => 'Mme. Sarah Oumgari',
            'Iban' => 'GB11SAPY60939250523048',
            'Bic'=> 'SAPYXX',
            'type' => 'Privilège Diamant',
            'ouverture' => '15 decembre 2018',
            'expiration' => '15 decembre 2027',
            'reference' => 'VTC-CERT-2018-5892',
        ];

        $pdf = Pdf::loadView('pdf.certificat-bancaire', compact('client'))
            ->setPaper('A4', 'portrait');

        return $pdf->download('certificat-bancaire.pdf');
        // ou ->stream();
    }
}

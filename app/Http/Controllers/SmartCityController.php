<?php

namespace App\Http\Controllers;

class SmartCityController extends Controller
{
    public function index()
    {
        $utilities = [
            ['label' => 'Water Supply', 'status' => 'Normal — next refill 6 AM tomorrow'],
            ['label' => 'Power Backup', 'status' => 'Generator fuel at 82%'],
            ['label' => 'Street Lighting', 'status' => 'All zones operational'],
            ['label' => 'Waste Collection', 'status' => 'Scheduled — 7:30 AM daily'],
            ['label' => 'CCTV Network', 'status' => '48 / 48 cameras online'],
            ['label' => 'Gate Access', 'status' => 'Biometric + QR active'],
        ];

        return view('smart.index', compact('utilities'));
    }
}

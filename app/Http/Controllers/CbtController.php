<?php

namespace App\Http\Controllers;

class CbtController extends Controller
{
    public function index()
    {
        return redirect()->away('https://cbt-sman7.semestalink.id');
    }

    public function showQuiz($quiz = null)
    {
        return redirect()->away('https://cbt-sman7.semestalink.id');
    }
}

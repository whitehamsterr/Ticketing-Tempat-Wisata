<?php
class HomeController extends Controller
{
    public function index(): void
    {
        $wisata = (new Wisata())->getDaftar(true);
        $this->view('home/index', ['title' => 'Tiket Wisata Puncak', 'wisata' => $wisata]);
    }

    public function forbidden(): void
    {
        $this->view('errors/403', ['title' => 'Akses ditolak']);
    }

    public function notFoundPage(): void
    {
        $this->view('errors/404', ['title' => 'Halaman tidak ditemukan']);
    }
}

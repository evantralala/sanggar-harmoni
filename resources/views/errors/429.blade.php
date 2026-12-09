@include('errors.layout', ['code' => 429, 'title' => 'Terlalu banyak percobaan', 'message' => 'Tunggu sebentar, lalu coba lagi.', 'href' => url()->previous(), 'button' => 'Coba lagi'])

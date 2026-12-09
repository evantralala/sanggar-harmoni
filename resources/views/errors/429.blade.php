@include('errors.layout', ['code' => 429, 'title' => __('Terlalu banyak percobaan'), 'message' => __('Tunggu sebentar, lalu coba lagi.'), 'href' => url()->previous(), 'button' => __('Coba lagi')])

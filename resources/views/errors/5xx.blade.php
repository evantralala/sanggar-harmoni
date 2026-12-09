@include('errors.layout', ['code' => $exception->getStatusCode(), 'title' => __('Ada gangguan'), 'message' => __('Coba muat ulang beberapa saat lagi.')])

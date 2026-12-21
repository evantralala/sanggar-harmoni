<?php

namespace App\Support;

class ConcertDefaults
{
    public const SECTION_KEYS = [
        'rules', 'program', 'about', 'songs', 'composer', 'choir',
        'conductor', 'soloists', 'members', 'accompanists', 'officials',
    ];

    public const NAME_TITLED = ['composer', 'choir', 'conductor'];

    public const FONTS = [
        'Outfit'            => 'wght@300;400;500;600',
        'Plus Jakarta Sans' => 'ital,wght@0,300;0,400;0,500;0,600;1,400',
        'DM Sans'           => 'ital,wght@0,300;0,400;0,500;0,600;1,400',
        'Montserrat'        => 'ital,wght@0,300;0,400;0,500;0,600;1,400',
        'Poppins'           => 'ital,wght@0,300;0,400;0,500;0,600;1,400',
        'Cormorant Garamond'=> 'ital,wght@0,400;0,500;0,600;1,400;1,500',
        'EB Garamond'       => 'ital,wght@0,400;0,500;0,600;1,400;1,500',
        'Playfair Display'  => 'ital,wght@0,400;0,500;0,600;1,400;1,500',
        'Lora'              => 'ital,wght@0,400;0,500;0,600;1,400;1,500',
        'Libre Baskerville' => 'ital,wght@0,400;0,700;1,400',
        'Instrument Serif'  => 'ital@0;1',
        'Marcellus'         => '',
        'Cinzel'            => 'wght@400;500;600',
        'Amiri'             => 'ital,wght@0,400;0,700;1,400;1,700',
        'Great Vibes'       => '',
        'Oswald'            => 'wght@300;400;500;600',
        'Shippori Mincho'   => 'wght@400;500;600;700',
        'Zen Kaku Gothic New' => 'wght@300;400;500;700',
        'Bebas Neue'        => '',
        'Righteous'         => '',
        'Fredoka'           => 'wght@300;400;500;600;700',
    ];

    public const TEMPLATES = [
        'natal-messiah' => 'Konser Natal: Messiah',
        'natal-lagu' => 'Konser Lagu Natal',
        'lebaran' => 'Halalbihalal Lebaran',
        'paskah' => 'Konser Paskah',
        'kemerdekaan' => 'Konser Kemerdekaan',
        'anniversary' => 'Anniversary',
        'imlek' => 'Perayaan Imlek',
        'festival-pop' => 'Festival Pop: Nyanyi Bareng',
        'festival-ceria' => 'Festival Musik Ceria',
        'festival-retro' => 'Festival Lagu Kenangan',
        'festival-terbuka' => 'Festival Panggung Terbuka',
    ];

    public static function template(string $key): ?array
    {
        if (!array_key_exists($key, self::TEMPLATES)) return null;
        $file = resource_path('templates/' . $key . '.json');
        if (!is_file($file)) return null;
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? self::normalize($data) : null;
    }

    public static function templateTickets(string $key): ?array
    {
        if (!array_key_exists($key, self::TEMPLATES)) return null;
        $file = resource_path('templates/' . $key . '.json');
        if (!is_file($file)) return null;
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data['tickets'] ?? null) ? \App\Support\Ticketing::config($data['tickets']) : null;
    }

    public const ORNAMENTS = [
        'none'    => 'Tanpa ornamen',
        'natal'   => 'Natal',
        'natal-lonceng' => 'Lonceng',
        'natal-salju' => 'Salju',
        'natal-betlehem' => 'Bintang Betlehem',
        'lebaran' => 'Lebaran',
        'lebaran-ketupat' => 'Ketupat gantung',
        'lebaran-geometri' => 'Geometri',
        'lebaran-bulan' => 'Bulan sabit',
        'paskah'  => 'Paskah',
        'paskah-lili' => 'Lili',
        'paskah-kupu' => 'Kupu-kupu',
        'paskah-fajar' => 'Fajar Paskah',
        'jepang'  => 'Jepang',
        'jepang-fuji' => 'Fuji',
        'jepang-kipas' => 'Kipas',
        'jepang-tsuru' => 'Bangau kertas',
        'merdeka' => 'Merdeka',
        'merdeka-pita' => 'Pita',
        'merdeka-parang' => 'Batik parang',
        'merdeka-garuda' => 'Garuda',
        'imlek'   => 'Imlek',
        'imlek-koin' => 'Koin',
        'imlek-petasan' => 'Petasan',
        'imlek-simpul' => 'Simpul',
        'festival-neon' => 'Equalizer neon',
        'festival-pastel' => 'Balon pastel',
        'festival-retro' => 'Piringan retro',
        'festival-panggung' => 'Lampu panggung',
        'custom'  => 'Gambar sendiri',
    ];

    public const ICONS = [
        'auto' => 'Ikut ornamen', 'star' => 'Bintang', 'lebaran' => 'Ketupat', 'paskah' => 'Salib', 'jepang' => 'Lentera', 'merdeka' => 'Bendera', 'imlek' => 'Bunga mei',
    ];

    public const ICON_GLYPHS = [
        'star' => '<path d="M12 1.5l1.9 7.1 7.1 1.9-7.1 1.9L12 19.5l-1.9-7.1-7.1-1.9 7.1-1.9z" fill="currentColor"/>',
        'lebaran' => '<path d="M12 3.5L19.5 11L12 18.5L4.5 11Z" fill="currentColor" fill-opacity=".18" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/><path d="M8.25 7.25L15.75 14.75M15.75 7.25L8.25 14.75M10.1 5.4L17.6 12.9M13.9 5.4L6.4 12.9M6.4 9.1L13.9 16.6M17.6 9.1L10.1 16.6" stroke="currentColor" stroke-width=".8" opacity=".8"/><path d="M12 18.5Q11 21 8.5 22.5M12 18.5Q13.4 21 16 21.6" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>',
        'paskah' => '<path d="M10.8 3.5H13.2V20.5H10.8ZM6.5 7.8H17.5V10.2H6.5Z" fill="currentColor"/><path d="M18.5 13.7L20.8 14.6M14.7 17.5L15.6 19.8M9.3 17.5L8.4 19.8M5.5 13.7L3.2 14.6M5.5 8.3L3.2 7.4M9.3 4.5L8.4 2.2M14.7 4.5L15.6 2.2M18.5 8.3L20.8 7.4" stroke="currentColor" stroke-width=".9" stroke-linecap="round" opacity=".6"/>',
        'jepang' => '<path d="M12 1.5V3.5M12 21V23" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/><rect x="8.5" y="3.5" width="7" height="2" rx=".6" fill="currentColor"/><rect x="8.5" y="19" width="7" height="2" rx=".6" fill="currentColor"/><path d="M8.5 5.5H15.5C19.6 7 20.6 10 20.6 12.25S19.6 17.5 15.5 19H8.5C4.4 17.5 3.4 14.5 3.4 12.25S4.4 7 8.5 5.5Z" fill="currentColor" fill-opacity=".2" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/><path d="M5.7 9.3H18.3M5 12.25H19M5.7 15.2H18.3" stroke="currentColor" stroke-width=".8" opacity=".7"/>',
        'merdeka' => '<path d="M5 2.5V22" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M5.8 4C9 3 11 5 14.5 4.2C16.5 3.8 18 3.9 19.5 4.4V9.4C18 8.9 16.5 8.8 14.5 9.2C11 10 9 8 5.8 9Z" fill="currentColor"/><path d="M5.8 9C9 8 11 10 14.5 9.2C16.5 8.8 18 8.9 19.5 9.4V14.4C18 13.9 16.5 13.8 14.5 14.2C11 15 9 13 5.8 14Z" fill="#fff" stroke="currentColor" stroke-width=".8"/>',
        'imlek' => '<g fill="currentColor" fill-opacity=".22" stroke="currentColor" stroke-width="1.2"><circle cx="12" cy="6.2" r="3.9"/><circle cx="17.5" cy="10.2" r="3.9"/><circle cx="15.4" cy="16.7" r="3.9"/><circle cx="8.6" cy="16.7" r="3.9"/><circle cx="6.5" cy="10.2" r="3.9"/></g><circle cx="12" cy="12" r="2.6" fill="currentColor"/><path d="M12 12L14.1 9.1M12 12L15.4 13.1M12 12L12 15.6M12 12L8.6 13.1M12 12L9.9 9.1" stroke="currentColor" stroke-width=".7" opacity=".6"/>',
        'natal-lonceng' => '<g transform="translate(12 13.2) scale(.36)" fill="currentColor"><path d="M0 -30C-7 -30 -11 -25 -11 -17C-11 -5 -14 5 -22 11L22 11C14 5 11 -5 11 -17C11 -25 7 -30 0 -30Z"/><rect x="-24" y="10" width="48" height="5" rx="2.5"/><circle cx="0" cy="19.5" r="5"/></g><path d="M12 1.2V2.6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>',
        'natal-salju' => '<path d="M12 12L12 2M12 7.5L9.9 5.4M12 7.5L14.1 5.4M12 4.8L10.4 3.2M12 4.8L13.6 3.2M12 12L20.7 7M15.9 9.8L16.7 6.9M15.9 9.8L18.8 10.5M18.2 8.4L18.8 6.3M18.2 8.4L20.4 9M12 12L20.7 17M15.9 14.2L18.8 13.5M15.9 14.2L16.7 17.1M18.2 15.6L20.4 15M18.2 15.6L18.8 17.7M12 12L12 22M12 16.5L14.1 18.6M12 16.5L9.9 18.6M12 19.2L13.6 20.8M12 19.2L10.4 20.8M12 12L3.3 17M8.1 14.2L7.3 17.1M8.1 14.2L5.2 13.5M5.8 15.6L5.2 17.7M5.8 15.6L3.6 15M12 12L3.3 7M8.1 9.8L5.2 10.5M8.1 9.8L7.3 6.9M5.8 8.4L3.6 9M5.8 8.4L5.2 6.3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>',
        'natal-betlehem' => '<g fill="currentColor"><path d="M12 0.5L12.7 7.3L18 3L13.7 8.3L20.5 9L13.7 9.7L18 15L12.7 10.7L12 17.5L11.3 10.7L6 15L10.3 9.7L3.5 9L10.3 8.3L6 3L11.3 7.3Z"/><path d="M12 9L13 22L12 23.4L11 22Z"/></g>',
        'lebaran-ketupat' => '<path d="M8 0.5V4.5M16 0.5V9" stroke="currentColor" stroke-width="1"/><path d="M8 4.4L12.8 9.2L8 14L3.2 9.2Z" fill="currentColor" fill-opacity=".22" stroke="currentColor" stroke-width="0.4" stroke-linejoin="round"/><path d="M4.4 8L9.2 12.8M11.6 8L6.8 12.8M5.6 6.8L10.4 11.6M10.4 6.8L5.6 11.6M6.8 5.6L11.6 10.4M9.2 5.6L4.4 10.4" stroke="currentColor" stroke-width="0.3" opacity=".85"/><path d="M8 14Q7.1 17.6 4.7 19.4M8 14Q9.2 17 10.7 18.2" fill="none" stroke="currentColor" stroke-width="0.5" stroke-linecap="round"/><path d="M16 8.8L21.8 14.6L16 20.4L10.2 14.6Z" fill="currentColor" fill-opacity=".22" stroke="currentColor" stroke-width="0.5" stroke-linejoin="round"/><path d="M11.7 13.2L17.4 18.9M20.3 13.2L14.6 18.9M13.1 11.7L18.9 17.5M18.9 11.7L13.1 17.5M14.6 10.3L20.3 16M17.4 10.3L11.7 16" stroke="currentColor" stroke-width="0.3" opacity=".85"/><path d="M16 20.4Q14.9 24.7 12 26.8M16 20.4Q17.4 24 19.2 25.4" fill="none" stroke="currentColor" stroke-width="0.6" stroke-linecap="round"/>',
        'lebaran-geometri' => '<path d="M4.9 4.9L19.1 4.9L19.1 19.1L4.9 19.1ZM12 2L22 12L12 22L2 12Z" fill="currentColor" fill-opacity=".18" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/><circle cx="12" cy="12" r="3.2" fill="currentColor"/>',
        'lebaran-bulan' => '<g fill="currentColor"><path d="M16.6 4.2A10 10 0 1 0 16.6 20.8A8.4 8.4 0 0 1 16.6 4.2Z" transform="rotate(-30 11 12.5)"/><path d="M16.5 5.4L17.4 7.8L19.9 7.9L17.9 9.5L18.6 11.9L16.5 10.5L14.4 11.9L15.1 9.5L13.1 7.9L15.6 7.8Z"/></g>',
        'paskah-lili' => '<g fill="currentColor"><g transform="translate(12 12) rotate(0) scale(0.4)"><path d="M0 0C-7 -8 -8 -18 0 -30C8 -18 7 -8 0 0Z" transform="rotate(0)" fill-opacity="1"/><path d="M0 0C-7 -8 -8 -16 0 -26C8 -16 7 -8 0 0Z" transform="rotate(60)" fill-opacity="0.7"/><path d="M0 0C-7 -8 -8 -18 0 -30C8 -18 7 -8 0 0Z" transform="rotate(120)" fill-opacity="1"/><path d="M0 0C-7 -8 -8 -16 0 -26C8 -16 7 -8 0 0Z" transform="rotate(180)" fill-opacity="0.7"/><path d="M0 0C-7 -8 -8 -18 0 -30C8 -18 7 -8 0 0Z" transform="rotate(240)" fill-opacity="1"/><path d="M0 0C-7 -8 -8 -16 0 -26C8 -16 7 -8 0 0Z" transform="rotate(300)" fill-opacity="0.7"/><path d="M0 -4L0 -22" transform="rotate(0)" stroke="var(--bg)" stroke-width="1" opacity=".45"/><path d="M0 -4L0 -18" transform="rotate(60)" stroke="var(--bg)" stroke-width="1" opacity=".45"/><path d="M0 -4L0 -22" transform="rotate(120)" stroke="var(--bg)" stroke-width="1" opacity=".45"/><path d="M0 -4L0 -18" transform="rotate(180)" stroke="var(--bg)" stroke-width="1" opacity=".45"/><path d="M0 -4L0 -22" transform="rotate(240)" stroke="var(--bg)" stroke-width="1" opacity=".45"/><path d="M0 -4L0 -18" transform="rotate(300)" stroke="var(--bg)" stroke-width="1" opacity=".45"/><path d="M0 0L-5 -8.7" stroke="var(--bg)" stroke-width="1.2" opacity=".7"/><circle cx="-5.5" cy="-9.5" r="1.6" fill="var(--bg)" opacity=".8"/><path d="M0 0L1.7 -9.8" stroke="var(--bg)" stroke-width="1.2" opacity=".7"/><circle cx="1.9" cy="-10.8" r="1.6" fill="var(--bg)" opacity=".8"/><path d="M0 0L7.7 -6.4" stroke="var(--bg)" stroke-width="1.2" opacity=".7"/><circle cx="8.4" cy="-7.1" r="1.6" fill="var(--bg)" opacity=".8"/><path d="M0 0L10 0" stroke="var(--bg)" stroke-width="1.2" opacity=".7"/><circle cx="11" cy="0" r="1.6" fill="var(--bg)" opacity=".8"/><path d="M0 0L7.7 6.4" stroke="var(--bg)" stroke-width="1.2" opacity=".7"/><circle cx="8.4" cy="7.1" r="1.6" fill="var(--bg)" opacity=".8"/><path d="M0 0L1.7 9.8" stroke="var(--bg)" stroke-width="1.2" opacity=".7"/><circle cx="1.9" cy="10.8" r="1.6" fill="var(--bg)" opacity=".8"/><circle r="3"/></g></g>',
        'paskah-kupu' => '<g fill="currentColor"><g transform="translate(12 12) rotate(0) scale(0.3)"><path d="M0 0C-6 -14 -24 -26 -34 -20C-42 -14 -30 -2 -12 2C-28 6 -34 18 -24 24C-14 28 -4 16 0 4Z" fill-opacity=".85"/><path d="M0 0C-6 -14 -24 -26 -34 -20C-42 -14 -30 -2 -12 2C-28 6 -34 18 -24 24C-14 28 -4 16 0 4Z" transform="scale(-1 1)" fill-opacity=".85"/><path d="M-14 -10C-18 -12 -22 -12 -26 -10M-14 14C-18 16 -20 18 -20 20" transform="" stroke="var(--bg)" stroke-width="1.4" fill="none" opacity=".45"/><path d="M14 -10C18 -12 22 -12 26 -10M14 14C18 16 20 18 20 20" stroke="var(--bg)" stroke-width="1.4" fill="none" opacity=".45"/><rect x="-2" y="-10" width="4" height="28" rx="2"/><path d="M-1 -10Q-6 -20 -10 -24M1 -10Q6 -20 10 -24" stroke="currentColor" stroke-width="1.4" fill="none" stroke-linecap="round"/></g></g>',
        'paskah-fajar' => '<path d="M0 0Q11 -1.3 22 0M1.6 -0.1q0.8 -1.1 1.1 -2.2M1.6 -0.1q0.8 1.1 1.1 2.2M3.1 -0.3q1.1 -1.6 1.6 -3.3M3.1 -0.3q1.1 1.6 1.6 3.3M4.7 -0.4q1.5 -2.1 2.1 -4.3M4.7 -0.4q1.5 2.1 2.1 4.3M6.3 -0.5q1.8 -2.5 2.5 -5.1M6.3 -0.5q1.8 2.5 2.5 5.1M7.9 -0.6q2 -2.8 2.8 -5.7M7.9 -0.6q2 2.8 2.8 5.7M9.4 -0.6q2.1 -3 3 -6M9.4 -0.6q2.1 3 3 6M11 -0.7q2.2 -3.1 3.1 -6.2M11 -0.7q2.2 3.1 3.1 6.2M12.6 -0.6q2.1 -3 3 -6M12.6 -0.6q2.1 3 3 6M14.1 -0.6q2 -2.8 2.8 -5.7M14.1 -0.6q2 2.8 2.8 5.7M15.7 -0.5q1.8 -2.5 2.5 -5.1M15.7 -0.5q1.8 2.5 2.5 5.1M17.3 -0.4q1.5 -2.1 2.1 -4.3M17.3 -0.4q1.5 2.1 2.1 4.3M18.9 -0.3q1.1 -1.6 1.6 -3.3M18.9 -0.3q1.1 1.6 1.6 3.3M20.4 -0.1q0.8 -1.1 1.1 -2.2M20.4 -0.1q0.8 1.1 1.1 2.2" transform="translate(5 21) rotate(-60)" fill="none" stroke="currentColor" stroke-width="1.1" stroke-linecap="round"/>',
        'merdeka-pita' => '<circle cx="12" cy="12" r="10.5" fill="none" stroke="currentColor" stroke-width="1.3"/><path d="M12 5.4L13.7 10.3L18.8 10.4L14.8 13.5L16.2 18.4L12 15.5L7.8 18.4L9.2 13.5L5.2 10.4L10.3 10.3Z" fill="currentColor"/>',
        'merdeka-parang' => '<g fill="currentColor"><path d="M0 0C10 -6 18 -2 20 6C22 14 14 20 6 16C14 12 12 4 4 6C-4 8 -6 18 0 24C-10 18 -10 6 0 0Z" transform="translate(6 16) rotate(-45) scale(0.6)" opacity="1"/><path d="M0 0C10 -6 18 -2 20 6C22 14 14 20 6 16C14 12 12 4 4 6C-4 8 -6 18 0 24C-10 18 -10 6 0 0Z" transform="translate(13 9) rotate(-45) scale(0.6)" opacity="1"/></g><path d="M2 22L22 2" stroke="currentColor" stroke-width="1" opacity=".6"/>',
        'merdeka-garuda' => '<g fill="currentColor"><g transform="translate(12 13) scale(-1 1)" opacity="1"><path d="M1.9 -1.5L20.5 -2.4Q22.1 -1.5 20.6 -0.5L2.1 1.3ZM1.6 -1.8L21.6 -6Q23.4 -5.4 22 -4.1L2.3 0.9ZM1.3 -2L18.7 -8.6Q20.6 -8.3 19.5 -6.8L2.4 0.5ZM1 -2.2L15.6 -10.5Q17.5 -10.5 16.6 -8.8L2.4 0.2ZM0.6 -2.4L12.4 -11.7Q14.2 -12 13.7 -10.2L2.4 -0.2ZM0.3 -2.4L9.2 -12.1Q11 -12.7 10.7 -10.8L2.4 -0.6ZM-0.1 -2.4L6.3 -11.9Q7.9 -12.7 7.9 -10.8L2.2 -1Z" fill-opacity=".8"/><path d="M0 -1.2Q10 -8.8 17.6 -6Q9.6 -2.8 0 2Z"/></g><g transform="translate(12 13) scale(1 1)" opacity="1"><path d="M1.9 -1.5L20.5 -2.4Q22.1 -1.5 20.6 -0.5L2.1 1.3ZM1.6 -1.8L21.6 -6Q23.4 -5.4 22 -4.1L2.3 0.9ZM1.3 -2L18.7 -8.6Q20.6 -8.3 19.5 -6.8L2.4 0.5ZM1 -2.2L15.6 -10.5Q17.5 -10.5 16.6 -8.8L2.4 0.2ZM0.6 -2.4L12.4 -11.7Q14.2 -12 13.7 -10.2L2.4 -0.2ZM0.3 -2.4L9.2 -12.1Q11 -12.7 10.7 -10.8L2.4 -0.6ZM-0.1 -2.4L6.3 -11.9Q7.9 -12.7 7.9 -10.8L2.2 -1Z" fill-opacity=".8"/><path d="M0 -1.2Q10 -8.8 17.6 -6Q9.6 -2.8 0 2Z"/></g><path d="M10.6 11C10.6 8.6 13.4 8.6 13.4 11L13 18L12 20L11 18Z"/></g>',
        'jepang-fuji' => '<circle cx="16" cy="7" r="4" fill="currentColor" opacity=".85"/><path d="M1.5 21L9 10.5Q10.5 9 12 10.5L22.5 21Z" fill="currentColor" fill-opacity=".25" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/><path d="M9 10.5Q10.5 9 12 10.5L13.8 13L12.5 12.4L11.4 13.6L10.4 12.4L9 13.4L7.6 12.8Z" fill="currentColor"/>',
        'jepang-kipas' => '<path d="M7.8 17.5L-2.1 13.9A15 15 0 0 1 26.1 13.9L16.2 17.5A4.5 4.5 0 0 0 7.8 17.5Z" fill="currentColor" fill-opacity=".22" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/><path d="M12 19L-2.1 13.9M12 19L0.1 9.9M12 19L3.4 6.7M12 19L7.5 4.7M12 19L12 4M12 19L16.5 4.7M12 19L20.6 6.7M12 19L23.9 9.9M12 19L26.1 13.9" stroke="currentColor" stroke-width=".6" opacity=".8"/><circle cx="12" cy="19" r="1.6"/>',
        'jepang-tsuru' => '<g fill="currentColor"><g transform="translate(11 16) rotate(0) scale(0.4)"><path d="M0 0L-30 -6L-8 -12L4 -34L10 -10L36 -18L14 2L24 4L10 8Z"/><path d="M-8 -12L10 -10L4 -34M10 -10L14 2" fill="none" stroke="var(--bg)" stroke-width="1" opacity=".4"/><path d="M-30 -6L-36 -2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g></g>',
        'imlek-koin' => '<g fill="currentColor"><path d="M1.5 12a10.5 10.5 0 1 0 21 0a10.5 10.5 0 1 0 -21 0ZM8.6 8.6L15.4 8.6L15.4 15.4L8.6 15.4Z" fill-rule="evenodd"/><circle cx="12" cy="12" r="8.2" fill="none" stroke="var(--bg)" stroke-width="0.8" opacity=".45"/></g>',
        'imlek-petasan' => '<g fill="currentColor"><g transform="translate(10 14) rotate(20) scale(0.5)"><rect x="-7" y="-16" width="14" height="32" rx="2"/><path d="M-7 -10h14M-7 10h14" stroke="var(--bg)" stroke-width="1.6" opacity=".45"/><rect x="-8.5" y="-18" width="17" height="4" rx="1.5"/><rect x="-8.5" y="14" width="17" height="4" rx="1.5"/></g></g><path d="M11.6 6.6Q13 3 16 2.6" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/><path d="M17.5 1.5l.5 1.5 1.5.5-1.5.5-.5 1.5-.5-1.5-1.5-.5 1.5-.5z" fill="currentColor"/>',
        'imlek-simpul' => '<g fill="currentColor"><clipPath id="kg129"><path d="M12 2.5L18.9 9.4L12 16.3L5.1 9.4Z"/></clipPath><path d="M12 2.5L18.9 9.4L12 16.3L5.1 9.4Z" fill="currentColor" fill-opacity=".2" stroke="currentColor" stroke-width="0.7" stroke-linejoin="round"/><path d="M3.1 8.4L13 18.3M13 0.5L3.1 10.4M5.1 6.4L15 16.3M15 2.5L5.1 12.4M7 4.5L16.9 14.4M16.9 4.5L7 14.4M9 2.5L18.9 12.4M18.9 6.4L9 16.3M11 0.5L20.9 10.4M20.9 8.4L11 18.3" clip-path="url(#kg129)" stroke="currentColor" stroke-width="0.8"/><circle cx="17.1" cy="4.3" r="2" fill="none" stroke="currentColor" stroke-width="0.7"/><circle cx="17.1" cy="14.5" r="2" fill="none" stroke="currentColor" stroke-width="0.7"/><circle cx="6.9" cy="14.5" r="2" fill="none" stroke="currentColor" stroke-width="0.7"/><circle cx="6.9" cy="4.3" r="2" fill="none" stroke="currentColor" stroke-width="0.7"/><rect x="10.7" y="17.3" width="2.6" height="1.7" rx="0.5"/><path d="M10.7 19L9.9 26.6M11.3 19L10.9 26.6M12 19L12 26.6M12.7 19L13.1 26.6M13.3 19L14.1 26.6" stroke="currentColor" stroke-width="0.5" stroke-linecap="round"/></g>',
        'festival-neon' => '<rect x="8.6" y="2" width="6.8" height="11.5" rx="3.4" fill="currentColor"/><path d="M5.6 10.4a6.4 6.4 0 0 0 12.8 0M12 16.8V21.5M8.4 21.5h7.2" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>',
        'festival-pastel' => '<g fill="currentColor"><g transform="translate(7 3) scale(0.8)" opacity="1"><ellipse cx="0" cy="18" rx="6" ry="4.4" transform="rotate(-20 0 18)"/><ellipse cx="18" cy="14" rx="6" ry="4.4" transform="rotate(-20 18 14)"/><path d="M5 17V-2L23 -6V13" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M5 -2L23 -6V0L5 4Z"/></g></g>',
        'festival-retro' => '<g fill="currentColor"><circle cx="12" cy="12" r="10.5"/><circle cx="12" cy="12" r="9.5" fill="none" stroke="var(--bg)" stroke-width=".5" opacity=".35"/><circle cx="12" cy="12" r="8.2" fill="none" stroke="var(--bg)" stroke-width=".5" opacity=".35"/><circle cx="12" cy="12" r="6.9" fill="none" stroke="var(--bg)" stroke-width=".5" opacity=".35"/><circle cx="12" cy="12" r="5.7" fill="none" stroke="var(--bg)" stroke-width=".5" opacity=".35"/><circle cx="12" cy="12" r="3.1" fill="var(--bg)" opacity=".85"/><circle cx="12" cy="12" r="2.3"/><circle cx="12" cy="12" r="0.5" fill="var(--bg)"/><path d="M5.5 6.2A8.8 8.8 0 0 1 14.1 3.4" fill="none" stroke="var(--bg)" stroke-width=".8" opacity=".45"/></g>',
        'festival-panggung' => '<g fill="currentColor"><path d="M3 4.5L8.5 2.5L10.6 8.2L5.1 10.2Z"/><path d="M9.6 6L21.5 20.5H11.4Z" opacity=".35"/><path d="M16 2.6L16.8 4.9L19.2 4.9L17.2 6.4L18 8.8L16 7.3L14 8.8L14.8 6.4L12.8 4.9L15.2 4.9Z"/></g>',
    ];

    public const THEME_PRESETS = [
        'natal-emas' => [
            'label' => 'Natal Hitam Emas',
            'bg' => '#000000', 'bgSoft' => '#08080a', 'card' => '#0f0f12', 'ink' => '#f6f3ec', 'accent' => '#d8b56a',
            'headingFont' => 'Outfit', 'bodyFont' => 'Cormorant Garamond', 'accentFont' => 'Instrument Serif',
            'ornament' => 'natal', 'sparkles' => true, 'grain' => true,
        ],
        'natal-merah' => [
            'label' => 'Natal Merah',
            'bg' => '#2b070d', 'bgSoft' => '#350a12', 'card' => '#420e18', 'ink' => '#fbf0e6', 'accent' => '#e3bf74',
            'headingFont' => 'Playfair Display', 'bodyFont' => 'Lora', 'accentFont' => 'Playfair Display',
            'ornament' => 'natal', 'sparkles' => true, 'grain' => true,
        ],
        'natal-lonceng' => [
            'label' => 'Natal Lonceng',
            'bg' => '#0d2418', 'bgSoft' => '#11301f', 'card' => '#163a27', 'ink' => '#f7f1e3', 'accent' => '#e0b864',
            'headingFont' => 'Cinzel', 'bodyFont' => 'EB Garamond', 'accentFont' => 'Great Vibes',
            'ornament' => 'natal-lonceng', 'sparkles' => true, 'grain' => true,
        ],
        'natal-salju' => [
            'label' => 'Natal Salju',
            'bg' => '#eef3f8', 'bgSoft' => '#e2eaf2', 'card' => '#ffffff', 'ink' => '#16243a', 'accent' => '#4f7aa8',
            'headingFont' => 'Montserrat', 'bodyFont' => 'Lora', 'accentFont' => 'Playfair Display',
            'ornament' => 'natal-salju', 'sparkles' => true, 'grain' => false,
        ],
        'natal-betlehem' => [
            'label' => 'Natal Bintang Betlehem',
            'bg' => '#0a1230', 'bgSoft' => '#0e1840', 'card' => '#13204f', 'ink' => '#f3efe4', 'accent' => '#f0c75e',
            'headingFont' => 'Cinzel', 'bodyFont' => 'Cormorant Garamond', 'accentFont' => 'Cormorant Garamond',
            'ornament' => 'natal-betlehem', 'sparkles' => true, 'grain' => true,
        ],
        'lebaran-zamrud' => [
            'label' => 'Lebaran Hijau',
            'bg' => '#052219', 'bgSoft' => '#082b20', 'card' => '#0c3527', 'ink' => '#f4f0e2', 'accent' => '#dcc074',
            'headingFont' => 'Marcellus', 'bodyFont' => 'Lora', 'accentFont' => 'Amiri',
            'ornament' => 'lebaran', 'sparkles' => true, 'grain' => true,
        ],
        'lebaran-ketupat' => [
            'label' => 'Lebaran Ketupat',
            'bg' => '#f6f1e1', 'bgSoft' => '#ede5cf', 'card' => '#fffdf6', 'ink' => '#1f2a17', 'accent' => '#3f7a3a',
            'headingFont' => 'Poppins', 'bodyFont' => 'Lora', 'accentFont' => 'Amiri',
            'ornament' => 'lebaran-ketupat', 'sparkles' => false, 'grain' => false,
        ],
        'lebaran-geometri' => [
            'label' => 'Lebaran Geometri',
            'bg' => '#0b2236', 'bgSoft' => '#0f2b44', 'card' => '#143452', 'ink' => '#f1ede2', 'accent' => '#d9b25f',
            'headingFont' => 'Marcellus', 'bodyFont' => 'EB Garamond', 'accentFont' => 'Amiri',
            'ornament' => 'lebaran-geometri', 'sparkles' => false, 'grain' => true,
        ],
        'lebaran-bulan' => [
            'label' => 'Lebaran Bulan Sabit',
            'bg' => '#2a1238', 'bgSoft' => '#331745', 'card' => '#3d1c52', 'ink' => '#f7efe6', 'accent' => '#e8c27a',
            'headingFont' => 'Playfair Display', 'bodyFont' => 'Lora', 'accentFont' => 'Amiri',
            'ornament' => 'lebaran-bulan', 'sparkles' => true, 'grain' => true,
        ],
        'paskah-terang' => [
            'label' => 'Paskah Putih',
            'bg' => '#faf6ee', 'bgSoft' => '#f2ecdf', 'card' => '#ffffff', 'ink' => '#231e15', 'accent' => '#a3822f',
            'headingFont' => 'Cormorant Garamond', 'bodyFont' => 'EB Garamond', 'accentFont' => 'Cormorant Garamond',
            'ornament' => 'paskah', 'sparkles' => true, 'grain' => false,
        ],
        'paskah-lili' => [
            'label' => 'Paskah Lili',
            'bg' => '#f8f5ef', 'bgSoft' => '#efe9df', 'card' => '#ffffff', 'ink' => '#2c2a22', 'accent' => '#6f8a4e',
            'headingFont' => 'Cormorant Garamond', 'bodyFont' => 'EB Garamond', 'accentFont' => 'Great Vibes',
            'ornament' => 'paskah-lili', 'sparkles' => false, 'grain' => false,
        ],
        'paskah-kupu' => [
            'label' => 'Paskah Kupu-kupu',
            'bg' => '#f3eef7', 'bgSoft' => '#e9e1f0', 'card' => '#ffffff', 'ink' => '#2a2233', 'accent' => '#8a5fa8',
            'headingFont' => 'Plus Jakarta Sans', 'bodyFont' => 'Lora', 'accentFont' => 'Playfair Display',
            'ornament' => 'paskah-kupu', 'sparkles' => false, 'grain' => false,
        ],
        'paskah-fajar' => [
            'label' => 'Paskah Fajar',
            'bg' => '#1d1410', 'bgSoft' => '#261a14', 'card' => '#2f211a', 'ink' => '#fbf1e4', 'accent' => '#f0a85a',
            'headingFont' => 'Cinzel', 'bodyFont' => 'Cormorant Garamond', 'accentFont' => 'Instrument Serif',
            'ornament' => 'paskah-fajar', 'sparkles' => true, 'grain' => true,
        ],
        'anniversary-jepang' => [
            'label' => 'Anniversary Jepang',
            'bg' => '#b0111d', 'bgSoft' => '#141012', 'card' => '#1d1719', 'ink' => '#fff6ee', 'accent' => '#f4ead8',
            'headingFont' => 'Shippori Mincho', 'bodyFont' => 'Zen Kaku Gothic New', 'accentFont' => 'Shippori Mincho',
            'ornament' => 'jepang', 'sparkles' => false, 'grain' => true,
        ],
        'jepang-fuji' => [
            'label' => 'Jepang Fuji',
            'bg' => '#10213a', 'bgSoft' => '#142946', 'card' => '#193253', 'ink' => '#f5f1e8', 'accent' => '#e8806a',
            'headingFont' => 'Shippori Mincho', 'bodyFont' => 'Zen Kaku Gothic New', 'accentFont' => 'Shippori Mincho',
            'ornament' => 'jepang-fuji', 'sparkles' => false, 'grain' => true,
        ],
        'jepang-kipas' => [
            'label' => 'Jepang Kipas',
            'bg' => '#f5efe4', 'bgSoft' => '#ece3d3', 'card' => '#fffaf1', 'ink' => '#2b2320', 'accent' => '#b23a2e',
            'headingFont' => 'Shippori Mincho', 'bodyFont' => 'Zen Kaku Gothic New', 'accentFont' => 'Shippori Mincho',
            'ornament' => 'jepang-kipas', 'sparkles' => false, 'grain' => true,
        ],
        'jepang-tsuru' => [
            'label' => 'Jepang Bangau Kertas',
            'bg' => '#13201d', 'bgSoft' => '#182925', 'card' => '#1e322d', 'ink' => '#f2efe6', 'accent' => '#d8c48f',
            'headingFont' => 'Zen Kaku Gothic New', 'bodyFont' => 'Zen Kaku Gothic New', 'accentFont' => 'Shippori Mincho',
            'ornament' => 'jepang-tsuru', 'sparkles' => false, 'grain' => true,
        ],
        'merdeka' => [
            'label' => 'Kemerdekaan RI',
            'bg' => '#fbfaf7', 'bgSoft' => '#f3eee8', 'card' => '#ffffff', 'ink' => '#1c1515', 'accent' => '#ce1126',
            'headingFont' => 'Oswald', 'bodyFont' => 'DM Sans', 'accentFont' => 'Playfair Display',
            'ornament' => 'merdeka', 'sparkles' => false, 'grain' => false,
        ],
        'merdeka-pita' => [
            'label' => 'Merdeka Pita',
            'bg' => '#a3101f', 'bgSoft' => '#8c0d1a', 'card' => '#b3192a', 'ink' => '#fff8f2', 'accent' => '#ffffff',
            'headingFont' => 'Oswald', 'bodyFont' => 'DM Sans', 'accentFont' => 'Playfair Display',
            'ornament' => 'merdeka-pita', 'sparkles' => false, 'grain' => false,
        ],
        'merdeka-parang' => [
            'label' => 'Merdeka Batik Parang',
            'bg' => '#2a1a10', 'bgSoft' => '#33200f', 'card' => '#3d2716', 'ink' => '#f6ead8', 'accent' => '#c9963f',
            'headingFont' => 'Cinzel', 'bodyFont' => 'Libre Baskerville', 'accentFont' => 'Libre Baskerville',
            'ornament' => 'merdeka-parang', 'sparkles' => false, 'grain' => true,
        ],
        'merdeka-garuda' => [
            'label' => 'Merdeka Garuda',
            'bg' => '#fbf7f0', 'bgSoft' => '#f2ebe0', 'card' => '#ffffff', 'ink' => '#1d1a16', 'accent' => '#b8862b',
            'headingFont' => 'Oswald', 'bodyFont' => 'DM Sans', 'accentFont' => 'Playfair Display',
            'ornament' => 'merdeka-garuda', 'sparkles' => false, 'grain' => false,
        ],
        'imlek-merah' => [
            'label' => 'Imlek Merah',
            'bg' => '#5e0b10', 'bgSoft' => '#6a0d13', 'card' => '#791119', 'ink' => '#fff3dc', 'accent' => '#f2c14e',
            'headingFont' => 'Marcellus', 'bodyFont' => 'Lora', 'accentFont' => 'Cormorant Garamond',
            'ornament' => 'imlek', 'sparkles' => true, 'grain' => true,
        ],
        'imlek-koin' => [
            'label' => 'Imlek Koin',
            'bg' => '#1a0e0a', 'bgSoft' => '#22120d', 'card' => '#2b1610', 'ink' => '#fff2dc', 'accent' => '#e9b949',
            'headingFont' => 'Cinzel', 'bodyFont' => 'Lora', 'accentFont' => 'Cormorant Garamond',
            'ornament' => 'imlek-koin', 'sparkles' => true, 'grain' => true,
        ],
        'imlek-petasan' => [
            'label' => 'Imlek Petasan',
            'bg' => '#c8202b', 'bgSoft' => '#b31b25', 'card' => '#d52a35', 'ink' => '#fff6e6', 'accent' => '#ffd56b',
            'headingFont' => 'Marcellus', 'bodyFont' => 'Lora', 'accentFont' => 'Playfair Display',
            'ornament' => 'imlek-petasan', 'sparkles' => true, 'grain' => false,
        ],
        'imlek-simpul' => [
            'label' => 'Imlek Simpul',
            'bg' => '#fdf3e6', 'bgSoft' => '#f6e7d2', 'card' => '#ffffff', 'ink' => '#3a1a12', 'accent' => '#b5242c',
            'headingFont' => 'Playfair Display', 'bodyFont' => 'Lora', 'accentFont' => 'Cormorant Garamond',
            'ornament' => 'imlek-simpul', 'sparkles' => false, 'grain' => false,
        ],
        'festival-neon' => [
            'label' => 'Festival Neon Malam',
            'bg' => '#0b0820', 'bgSoft' => '#120d2e', 'card' => '#1a1440', 'ink' => '#f5f0ff', 'accent' => '#ff3ea5',
            'headingFont' => 'Bebas Neue', 'bodyFont' => 'Plus Jakarta Sans', 'accentFont' => 'Righteous',
            'ornament' => 'festival-neon', 'sparkles' => true, 'grain' => true,
        ],
        'festival-pastel' => [
            'label' => 'Festival Pastel Ceria',
            'bg' => '#fff4f2', 'bgSoft' => '#ffe8ec', 'card' => '#ffffff', 'ink' => '#3b2a4a', 'accent' => '#ff6f91',
            'headingFont' => 'Fredoka', 'bodyFont' => 'Plus Jakarta Sans', 'accentFont' => 'Fredoka',
            'ornament' => 'festival-pastel', 'sparkles' => false, 'grain' => false,
        ],
        'festival-retro' => [
            'label' => 'Festival Retro',
            'bg' => '#f4e6cc', 'bgSoft' => '#ecd9b6', 'card' => '#fff6e4', 'ink' => '#3a2414', 'accent' => '#d9531e',
            'headingFont' => 'Righteous', 'bodyFont' => 'DM Sans', 'accentFont' => 'Righteous',
            'ornament' => 'festival-retro', 'sparkles' => false, 'grain' => true,
        ],
        'festival-panggung' => [
            'label' => 'Festival Panggung Terbuka',
            'bg' => '#120d08', 'bgSoft' => '#1a130b', 'card' => '#241a0f', 'ink' => '#fff7e6', 'accent' => '#ffc83a',
            'headingFont' => 'Bebas Neue', 'bodyFont' => 'DM Sans', 'accentFont' => 'Bebas Neue',
            'ornament' => 'festival-panggung', 'sparkles' => true, 'grain' => true,
        ],
    ];

    public const PRESET_GROUPS = [
        'natal' => 'Natal', 'lebaran' => 'Lebaran', 'paskah' => 'Paskah', 'merdeka' => 'Kemerdekaan', 'jepang' => 'Anniversary Jepang', 'imlek' => 'Imlek', 'festival' => 'Festival',
    ];

    public const SECTION_OPTIONS = [
        'rules'        => ['showNumbers' => true],
        'program'      => ['showComposer' => true, 'showPerformer' => true],
        'about'        => [],
        'songs'        => ['showNumber' => true, 'showKind' => false, 'showTranslation' => true, 'showScripture' => true, 'showNotes' => true],
        'composer'     => ['showPhoto' => true, 'showYears' => true],
        'choir'        => ['showPhoto' => true],
        'conductor'    => ['showPhoto' => true],
        'soloists'     => ['showPhoto' => true, 'showBio' => true],
        'members'      => ['showPhotos' => true, 'showCount' => true],
        'accompanists' => ['showPhotos' => true, 'showCount' => true],
        'officials'    => ['showPhotos' => true, 'showCount' => true],
    ];

    public const HERO_OPTIONS = ['showCountdown' => true, 'showFacts' => true, 'showButtons' => true];
    public const FOOTER_OPTIONS = ['showGreeting' => true, 'showSocials' => true, 'showContacts' => true, 'showSponsors' => true];

    public static function sectionDefaults(): array
    {
        $rows = [
            ['key' => 'rules',        'visible' => true, 'navLabel' => 'Tata Tertib',   'eyebrow' => 'Mohon diperhatikan', 'title' => 'Tata Tertib', 'titleAccent' => 'Penonton'],
            ['key' => 'program',      'visible' => true, 'navLabel' => 'Program',       'eyebrow' => '', 'title' => 'Program', 'titleAccent' => 'Konser'],
            ['key' => 'about',        'visible' => true, 'navLabel' => 'Tentang Karya', 'eyebrow' => 'Catatan dari kami', 'title' => 'Tentang Konser', 'titleAccent' => ''],
            ['key' => 'songs',        'visible' => true, 'navLabel' => 'Lagu & Makna',  'eyebrow' => '', 'title' => 'Lagu &', 'titleAccent' => 'Makna'],
            ['key' => 'composer',     'visible' => true, 'navLabel' => 'Komposer',      'eyebrow' => 'Komposer', 'title' => '', 'titleAccent' => ''],
            ['key' => 'choir',        'visible' => true, 'navLabel' => 'Choir',         'eyebrow' => 'Tentang kami', 'title' => '', 'titleAccent' => ''],
            ['key' => 'conductor',    'visible' => true, 'navLabel' => 'Konduktor',     'eyebrow' => 'Konduktor', 'title' => '', 'titleAccent' => ''],
            ['key' => 'soloists',     'visible' => true, 'navLabel' => 'Solois',        'eyebrow' => '', 'title' => 'Para', 'titleAccent' => 'Solois'],
            ['key' => 'members',      'visible' => true, 'navLabel' => 'Anggota',       'eyebrow' => '', 'title' => 'Anggota', 'titleAccent' => 'Choir'],
            ['key' => 'accompanists', 'visible' => true, 'navLabel' => 'Pengiring',     'eyebrow' => '', 'title' => 'Para', 'titleAccent' => 'Pengiring'],
            ['key' => 'officials',    'visible' => true, 'navLabel' => 'Official',      'eyebrow' => '', 'title' => 'Tim', 'titleAccent' => 'Official'],
        ];
        return array_map(fn ($sec) => $sec + ['options' => self::SECTION_OPTIONS[$sec['key']]], $rows);
    }

    public static function blank(): array
    {
        return [
            'theme' => self::presetTheme('natal-emas'),
            'meta' => [
                'brandName' => 'Sanggar Harmoni', 'logo' => '', 'favicon' => '',
                'presenter' => '', 'title' => '', 'titleAccent' => '', 'subtitle' => '',
                'date' => '', 'time' => '', 'doorsOpen' => '', 'startAt' => '', 'durationMinutes' => 120,
                'venue' => '', 'venueAddress' => '', 'mapsUrl' => '',
            ],
            'hero' => ['videoType' => 'none', 'video' => '', 'youtubeUrl' => '', 'poster' => ''] + self::HERO_OPTIONS,
            'sections' => self::sectionDefaults(),
            'houseRules' => [],
            'program' => [],
            'about' => ['body' => ''],
            'composers' => [],
            'choir' => ['name' => '', 'photo' => '', 'bio' => ''],
            'conductors' => [],
            'soloists' => [],
            'members' => [],
            'accompanists' => [],
            'officials' => [],
            'footer' => ['greeting' => '', 'copyright' => '', 'socials' => [], 'contacts' => [], 'sponsors' => []] + self::FOOTER_OPTIONS,
        ];
    }

    public static function normalize(array $in): array
    {
        $d = self::blank();

        $d['theme'] = self::normalizeTheme(self::arr($in['theme'] ?? null));

        $m = self::arr($in['meta'] ?? null);
        foreach (['brandName', 'presenter', 'title', 'titleAccent', 'subtitle', 'date', 'time', 'doorsOpen', 'venue', 'venueAddress'] as $k) {
            $d['meta'][$k] = self::str($m[$k] ?? '', 200);
        }
        $d['meta']['logo'] = self::path($m['logo'] ?? '');
        $d['meta']['favicon'] = self::path($m['favicon'] ?? '');
        $d['meta']['mapsUrl'] = self::url($m['mapsUrl'] ?? '');
        $start = is_string($m['startAt'] ?? null) ? substr($m['startAt'], 0, 16) : '';
        $d['meta']['startAt'] = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $start) ? $start : '';
        $dur = $m['durationMinutes'] ?? 120;
        $d['meta']['durationMinutes'] = max(10, min(600, is_numeric($dur) ? (int) $dur : 120));

        $h = self::arr($in['hero'] ?? null);
        $d['hero']['videoType'] = self::oneOf($h['videoType'] ?? null, ['none', 'mp4', 'youtube']) ?? 'none';
        $d['hero']['video'] = self::path($h['video'] ?? '');
        $d['hero']['youtubeUrl'] = self::str($h['youtubeUrl'] ?? '', 300);
        $d['hero']['poster'] = self::path($h['poster'] ?? '');
        foreach (self::HERO_OPTIONS as $k => $def) {
            $d['hero'][$k] = self::bool($h[$k] ?? $def);
        }

        $defaults = collect(self::sectionDefaults())->keyBy('key');
        $seen = [];
        $sections = [];
        foreach (self::arr($in['sections'] ?? null) as $s) {
            $s = self::arr($s);
            $key = self::oneOf($s['key'] ?? null, self::SECTION_KEYS);
            if ($key === null || isset($seen[$key])) continue;
            $seen[$key] = true;
            $sections[] = [
                'key' => $key,
                'visible' => self::bool($s['visible'] ?? true),
                'navLabel' => self::str($s['navLabel'] ?? '', 40) ?: $defaults[$key]['navLabel'],
                'eyebrow' => self::str($s['eyebrow'] ?? '', 120),
                'title' => self::str($s['title'] ?? '', 120),
                'titleAccent' => self::str($s['titleAccent'] ?? '', 120),
                'options' => self::options(self::arr($s['options'] ?? null), self::SECTION_OPTIONS[$key]),
            ];
        }
        foreach ($defaults as $key => $def) {
            if (!isset($seen[$key])) $sections[] = $def;
        }
        $d['sections'] = $sections;

        $d['houseRules'] = self::list($in['houseRules'] ?? [], fn ($r) => [
            'title' => self::str($r['title'] ?? '', 120),
            'text' => RichText::clean($r['text'] ?? '', 600),
        ]);

        $legacy = array_key_exists('songs', $in);
        $program = $legacy
            ? self::mergeLegacySongs(self::arr($in['program'] ?? null), self::arr($in['songs'] ?? null))
            : ($in['program'] ?? []);
        $d['program'] = self::list($program, fn ($b) => [
            'type' => ($b['type'] ?? '') === 'intermission' ? 'intermission' : 'session',
            'title' => self::str($b['title'] ?? '', 150),
            'time' => self::str($b['time'] ?? '', 60),
            'showTime' => self::bool($b['showTime'] ?? true),
            'items' => ($b['type'] ?? '') === 'intermission' ? [] : self::list($b['items'] ?? [], fn ($i) => [
                'no' => self::str($i['no'] ?? '', 10),
                'title' => self::str($i['title'] ?? '', 200),
                'composer' => self::str($i['composer'] ?? '', 120),
                'performer' => self::str($i['performer'] ?? '', 200),
                'song' => self::song(self::arr($i['song'] ?? null), !$legacy),
            ]),
        ]);

        $d['about']['body'] = RichText::clean(self::arr($in['about'] ?? null)['body'] ?? '', 6000);

        $person = fn ($p) => [
            'name' => self::str($p['name'] ?? '', 120),
            'role' => self::str($p['role'] ?? '', 120),
            'photo' => self::path($p['photo'] ?? ''),
            'bio' => RichText::clean($p['bio'] ?? '', 3000),
            'notes' => self::notes($p['notes'] ?? null),
        ];
        $d['composers'] = self::list($in['composers'] ?? [], fn ($p) => $person($p) + ['years' => self::str($p['years'] ?? '', 60)]);
        $d['conductors'] = self::list($in['conductors'] ?? [], $person);
        $d['soloists'] = self::list($in['soloists'] ?? [], $person);

        $c = self::arr($in['choir'] ?? null);
        $d['choir'] = [
            'name' => self::str($c['name'] ?? '', 120),
            'photo' => self::path($c['photo'] ?? ''),
            'bio' => RichText::clean($c['bio'] ?? '', 4000),
        ];

        $roster = function ($g) {
            $people = $g['people'] ?? null;
            if (!is_array($people)) {
                $people = self::namesToPeople(is_string($g['names'] ?? null) ? $g['names'] : '');
            }
            return [
                'group' => self::str($g['group'] ?? '', 80),
                'people' => self::list($people, fn ($p) => [
                    'name' => self::str($p['name'] ?? '', 120),
                    'photo' => self::path($p['photo'] ?? ''),
                    'leader' => self::bool($p['leader'] ?? false),
                    'notes' => self::notes($p['notes'] ?? null),
                ], 150),
            ];
        };
        $d['members'] = self::list($in['members'] ?? [], $roster);
        $d['accompanists'] = self::list($in['accompanists'] ?? [], $roster);
        $d['officials'] = self::list($in['officials'] ?? [], $roster);

        $f = self::arr($in['footer'] ?? null);
        $d['footer'] = [
            'greeting' => self::str($f['greeting'] ?? '', 200),
            'copyright' => self::str($f['copyright'] ?? '', 200),
            'socials' => self::list($f['socials'] ?? [], fn ($s) => [
                'name' => self::str($s['name'] ?? '', 40),
                'url' => self::url($s['url'] ?? ''),
            ]),
            'contacts' => self::list($f['contacts'] ?? [], fn ($c) => [
                'label' => self::str($c['label'] ?? '', 60),
                'value' => self::str($c['value'] ?? '', 160),
                'url' => self::url($c['url'] ?? '', true),
            ]),
            'sponsors' => self::list($f['sponsors'] ?? [], fn ($s) => [
                'name' => self::str($s['name'] ?? '', 120),
                'logo' => self::path($s['logo'] ?? ''),
                'url' => self::url($s['url'] ?? ''),
                'visible' => self::bool($s['visible'] ?? true),
            ]),
        ];
        foreach (self::FOOTER_OPTIONS as $k => $def) {
            $d['footer'][$k] = self::bool($f[$k] ?? $def);
        }

        return $d;
    }

    public const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    public const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    public const DAYS_EN = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    public const MONTHS_EN = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    public const ZONES = ['Asia/Jakarta' => 'WIB', 'Asia/Pontianak' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'];

    public static function display(array $d): array
    {
        $start = $d['meta']['startAt'] ?? '';
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/', $start, $m)) return $d;
        if (($d['meta']['date'] ?? '') === '') {
            $dow = (int) date('w', mktime(12, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]));
            $d['meta']['date'] = str_starts_with(app()->getLocale(), 'en')
                ? self::DAYS_EN[$dow] . ', ' . (int) $m[3] . ' ' . self::MONTHS_EN[(int) $m[2] - 1] . ' ' . $m[1]
                : self::DAYS[$dow] . ', ' . (int) $m[3] . ' ' . self::MONTHS[(int) $m[2] - 1] . ' ' . $m[1];
        }
        if (($d['meta']['time'] ?? '') === '') {
            $zone = self::ZONES[config('app.timezone')] ?? '';
            $d['meta']['time'] = trim($m[4] . '.' . $m[5] . ' ' . $zone);
        }
        return $d;
    }

    private static function song(array $s, bool $showByDefault): array
    {
        return [
            'show' => self::bool($s['show'] ?? $showByDefault),
            'type' => self::str($s['type'] ?? '', 60),
            'voice' => self::str($s['voice'] ?? '', 60),
            'lyrics' => self::str($s['lyrics'] ?? '', 6000),
            'translation' => self::str($s['translation'] ?? '', 6000),
            'scripture' => self::str($s['scripture'] ?? '', 150),
            'notes' => RichText::clean($s['notes'] ?? '', 2000),
        ];
    }

    public static function titleKey(string $title): string
    {
        return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($title));
    }

    private static function mergeLegacySongs(array $program, array $groups): array
    {
        $program = array_values(array_filter($program, 'is_array'));
        $used = [];
        foreach ($groups as $g) {
            if (!is_array($g)) continue;
            foreach (self::arr($g['items'] ?? null) as $s) {
                if (!is_array($s)) continue;
                $key = self::titleKey((string) ($s['title'] ?? ''));
                $song = ['show' => true] + array_intersect_key($s, array_flip(['type', 'voice', 'lyrics', 'translation', 'scripture', 'notes']));
                $hit = null;
                foreach ($program as $bi => $b) {
                    if (($b['type'] ?? '') === 'intermission') continue;
                    foreach (self::arr($b['items'] ?? null) as $ii => $item) {
                        if (isset($used[$bi][$ii]) || !is_array($item)) continue;
                        if ($key !== '' && self::titleKey((string) ($item['title'] ?? '')) === $key) {
                            $hit = [$bi, $ii];
                            break 2;
                        }
                    }
                }
                if ($hit === null) {
                    $group = self::str($g['session'] ?? '', 150);
                    $bi = null;
                    foreach ($program as $i => $b) {
                        if (($b['type'] ?? '') !== 'intermission' && $group !== '' && self::titleKey((string) ($b['title'] ?? '')) !== '' && str_contains(self::titleKey($group), self::titleKey((string) $b['title']))) {
                            $bi = $i;
                            break;
                        }
                    }
                    if ($bi === null) {
                        $program[] = ['type' => 'session', 'title' => $group, 'time' => '', 'showTime' => true, 'items' => []];
                        $bi = array_key_last($program);
                    }
                    $program[$bi]['items'] = array_values(self::arr($program[$bi]['items'] ?? null));
                    $program[$bi]['items'][] = ['no' => (string) ($s['no'] ?? ''), 'title' => (string) ($s['title'] ?? ''), 'composer' => '', 'performer' => ''];
                    $hit = [$bi, array_key_last($program[$bi]['items'])];
                }
                [$bi, $ii] = $hit;
                $used[$bi][$ii] = true;
                $program[$bi]['items'][$ii]['song'] = $song;
            }
        }

        return $program;
    }

    public static function presetGroups(): array
    {
        $groups = [];
        foreach (self::THEME_PRESETS as $id => $p) {
            $fam = explode('-', $p['ornament'])[0];
            $groups[self::PRESET_GROUPS[$fam] ?? 'Lainnya'][] = $id;
        }
        $order = array_flip(array_values(self::PRESET_GROUPS));
        uksort($groups, fn ($a, $b) => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));
        return $groups;
    }

    public static function presetTheme(string $id): array
    {
        $p = self::THEME_PRESETS[$id] ?? self::THEME_PRESETS['natal-emas'];
        unset($p['label']);
        return ['preset' => $id] + $p + [
            'ornamentImage' => '', 'ornamentStrength' => 70,
            'icon' => 'auto', 'iconOwnColor' => false, 'iconBg' => $p['bg'], 'iconColor' => $p['accent'],
        ];
    }

    public static function normalizeTheme(array $t): array
    {
        $d = self::presetTheme('natal-emas');
        $preset = $t['preset'] ?? null;
        $d['preset'] = is_string($preset) && preg_match('/^[a-z0-9-]{1,40}$/', $preset) ? $preset : 'custom';
        foreach (['bg', 'bgSoft', 'card', 'ink', 'accent'] as $k) {
            $d[$k] = self::color($t[$k] ?? null, $d[$k]);
        }
        foreach (['headingFont', 'bodyFont', 'accentFont'] as $k) {
            $d[$k] = self::oneOf($t[$k] ?? null, array_keys(self::FONTS)) ?? $d[$k];
        }

        $fallbackOrn = self::THEME_PRESETS[$d['preset']]['ornament'] ?? 'none';
        $d['ornament'] = self::oneOf($t['ornament'] ?? null, array_keys(self::ORNAMENTS)) ?? $fallbackOrn;
        $d['ornamentImage'] = self::path($t['ornamentImage'] ?? '');
        if ($d['ornament'] === 'custom' && $d['ornamentImage'] === '') {
            $d['ornament'] = 'none';
        }
        $str = $t['ornamentStrength'] ?? 70;
        $d['ornamentStrength'] = max(0, min(100, is_numeric($str) ? (int) $str : 70));
        $d['sparkles'] = self::bool($t['sparkles'] ?? true);
        $d['grain'] = self::bool($t['grain'] ?? true);
        $d['icon'] = self::oneOf($t['icon'] ?? null, array_keys(self::ICONS)) ?? 'auto';
        $d['iconOwnColor'] = self::bool($t['iconOwnColor'] ?? false);
        $d['iconBg'] = self::color($t['iconBg'] ?? null, $d['bg']);
        $d['iconColor'] = self::color($t['iconColor'] ?? null, $d['accent']);
        return $d;
    }

    public static function normalizeCustomThemes($list): array
    {
        $out = [];
        foreach (array_slice(is_array($list) ? array_values($list) : [], 0, 40) as $t) {
            if (!is_array($t)) continue;
            $id = is_string($t['id'] ?? null) && preg_match('/^my-[a-z0-9]{4,20}$/', $t['id']) ? $t['id'] : null;
            if (!$id) continue;
            $out[] = ['id' => $id, 'label' => self::str($t['label'] ?? '', 40) ?: 'Tema saya']
                + array_merge(self::normalizeTheme($t), ['preset' => $id]);
        }
        return $out;
    }

    public static function youtubeId(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') return null;
        if (preg_match('~^[A-Za-z0-9_-]{11}$~', $url)) return $url;
        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return $m[1];
        }
        return null;
    }

    public static function onColor(string $hex): string
    {
        return self::isLight($hex) ? '#14110a' : '#ffffff';
    }

    public static function isLight(string $hex): bool
    {
        if (!preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $hex, $m)) return false;
        [$r, $g, $b] = array_map(fn ($x) => hexdec($x) / 255, [$m[1], $m[2], $m[3]]);
        $lin = fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        return (0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b)) > 0.4;
    }

    public static function iconParams(array $theme): array
    {
        $g = $theme['icon'] ?? 'auto';
        if ($g === 'auto') {
            $orn = $theme['ornament'] ?? 'none';
            $g = isset(self::ICON_GLYPHS[$orn]) ? $orn : 'star';
        }
        $own = !empty($theme['iconOwnColor']);
        $bg = self::color($own ? ($theme['iconBg'] ?? null) : ($theme['bg'] ?? null), '#000000');
        $fg = self::color($own ? ($theme['iconColor'] ?? null) : ($theme['accent'] ?? null), '#d8b56a');
        return ['g' => $g, 'b' => ltrim($bg, '#'), 'c' => ltrim($fg, '#')];
    }

    public static function iconSvg(string $glyph, string $bg, string $fg): string
    {
        $inner = self::ICON_GLYPHS[$glyph] ?? self::ICON_GLYPHS['star'];
        $bg = self::color($bg, '#000000');
        $fg = self::color($fg, '#d8b56a');
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" color="' . $fg . '">'
            . '<rect width="64" height="64" rx="14" fill="' . $bg . '"/>'
            . '<rect x="1.5" y="1.5" width="61" height="61" rx="12.5" fill="none" stroke="' . $fg . '" stroke-opacity=".45" stroke-width="2"/>'
            . '<g transform="translate(10 10) scale(1.8333)">' . str_replace('var(--bg)', $bg, $inner) . '</g>'
            . '</svg>';
    }

    public static function presetFontsUrl(): string
    {
        $families = [];
        foreach (self::THEME_PRESETS as $p) {
            array_push($families, $p['headingFont'], $p['bodyFont'], $p['accentFont']);
        }
        return self::familiesUrl($families);
    }

    public static function fontsUrl(array $theme): string
    {
        return self::familiesUrl([$theme['headingFont'], $theme['bodyFont'], $theme['accentFont']]);
    }

    private static function familiesUrl(array $families): string
    {
        $families = array_unique($families);
        $parts = [];
        foreach ($families as $name) {
            if (!array_key_exists($name, self::FONTS)) continue;
            $axis = self::FONTS[$name];
            $parts[] = 'family=' . str_replace(' ', '+', $name) . ($axis !== '' ? ':' . $axis : '');
        }
        return 'https://fonts.googleapis.com/css2?' . implode('&', $parts) . '&display=swap';
    }

    public static function namesToPeople(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $out[] = ['name' => rtrim(rtrim($line, '*')), 'photo' => '', 'leader' => str_ends_with($line, '*')];
        }
        return $out;
    }

    private static function list($items, callable $map, int $max = 200): array
    {
        if (!is_array($items)) return [];
        $out = [];
        foreach (array_slice(array_values($items), 0, $max) as $item) {
            if (is_array($item)) $out[] = $map($item);
        }
        return $out;
    }

    private static function notes($v): array
    {
        if (!is_array($v)) return [];
        $out = [];
        foreach (array_values($v) as $n) {
            $n = preg_replace('/\s+/u', ' ', self::str($n, 120));
            if ($n !== '') $out[] = $n;
        }
        return array_slice($out, 0, 5);
    }

    private static function str($v, int $max): string
    {
        if (!is_scalar($v)) return '';
        $v = str_replace("\r\n", "\n", trim((string) $v));
        return mb_substr($v, 0, $max);
    }

    private static function arr($v): array
    {
        return is_array($v) ? $v : [];
    }

    private static function oneOf($v, array $allowed): ?string
    {
        return is_string($v) && in_array($v, $allowed, true) ? $v : null;
    }

    private static function options($in, array $defaults): array
    {
        $out = [];
        foreach ($defaults as $k => $def) {
            $out[$k] = is_array($in) && array_key_exists($k, $in) ? self::bool($in[$k]) : $def;
        }
        return $out;
    }

    private static function bool($v): bool
    {
        return filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }

    private static function color($v, string $fallback): string
    {
        return is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtolower($v) : $fallback;
    }

    private static function path($v): string
    {
        $v = self::str($v, 300);
        return preg_match('~^/(uploads|assets)/[A-Za-z0-9/_.\-]+$~', $v) && !str_contains($v, '..') ? $v : '';
    }

    private static function url($v, bool $allowContact = false): string
    {
        $v = self::str($v, 500);
        if ($v === '') return '';
        if (preg_match('~^https?://~i', $v) && filter_var($v, FILTER_VALIDATE_URL)) return $v;
        if ($allowContact && preg_match('~^(mailto:|tel:)[^\s<>"]+$~i', $v)) return $v;
        return '';
    }
}

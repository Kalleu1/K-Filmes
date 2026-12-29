<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Coleções da Página Descobrir
    |--------------------------------------------------------------------------
    |
    | Define todas as coleções de filmes exibidas no painel de descoberta.
    | Adicionar novas coleções (editoriais, franquias, filtros) requer apenas
    | cadastrar um novo item neste array associativo.
    |
    | Tipos suportados ('type'):
    | - 'trending': Filmes em alta na semana ou dia (params: 'time_window').
    | - 'popular': Filmes mais populares no momento.
    | - 'top_rated': Filmes mais bem avaliados globalmente.
    | - 'now_playing': Filmes em exibição atualmente (BR).
    | - 'upcoming': Próximos lançamentos programados (BR).
    | - 'genre': Filmes filtrados por ID de gênero (params: 'genre_id').
    | - 'discover': Filmes descobertos com parâmetros flexíveis da API do TMDB.
    |
    | Opção 'rotate_pages': [min, max] alterna automaticamente a página base
    | buscada na TMDB por dia / renovação para evitar que os carrosséis
    | mostrem sempre os mesmos filmes.
    |
    */

    'streaming_providers' => [
        'netflix' => [
            'id' => '8',
            'name' => 'Netflix',
            'slug' => 'streaming-netflix',
        ],
        'prime-video' => [
            'id' => '119',
            'name' => 'Prime Video',
            'slug' => 'streaming-prime-video',
        ],
        'max' => [
            'id' => '1899|384',
            'name' => 'Max',
            'slug' => 'streaming-max',
        ],
        'disney-plus' => [
            'id' => '337',
            'name' => 'Disney+',
            'slug' => 'streaming-disney-plus',
        ],
        'apple-tv' => [
            'id' => '350',
            'name' => 'Apple TV+',
            'slug' => 'streaming-apple-tv',
        ],
        'globoplay' => [
            'id' => '307',
            'name' => 'Globoplay',
            'slug' => 'streaming-globoplay',
        ],
        'mubi' => [
            'id' => '11',
            'name' => 'MUBI',
            'slug' => 'streaming-mubi',
        ],
    ],

    'collections' => [
        // --- 1. Destaques Gerais (sempre página 1) ---
        'em-alta' => [
            'slug' => 'em-alta',
            'title' => 'Em Alta',
            'subtitle' => 'Os títulos mais procurados e discutidos da semana',
            'type' => 'trending',
            'icon' => 'fa-solid fa-fire',
            'params' => [
                'time_window' => 'week',
            ],
        ],

        'em-cartaz' => [
            'slug' => 'em-cartaz',
            'title' => 'Em Cartaz',
            'subtitle' => 'Filmes exibidos atualmente nos cinemas',
            'type' => 'now_playing',
            'icon' => 'fa-solid fa-ticket',
            'params' => [],
        ],

        'proximos-lancamentos' => [
            'slug' => 'proximos-lancamentos',
            'title' => 'Próximos Lançamentos',
            'subtitle' => 'Estreias aguardadas que chegarão em breve',
            'type' => 'upcoming',
            'icon' => 'fa-solid fa-calendar',
            'params' => [],
        ],

        'populares' => [
            'slug' => 'populares',
            'title' => 'Populares',
            'subtitle' => 'Os filmes mais assistidos pela comunidade',
            'type' => 'popular',
            'icon' => 'fa-solid fa-star',
            'rotate_pages' => [1, 5],
            'params' => [],
        ],

        'os-melhores-filmes' => [
            'slug' => 'os-melhores-filmes',
            'title' => 'Os Melhores Filmes',
            'subtitle' => 'As maiores obras do cinema, ordenadas pela avaliação da comunidade',
            'type' => 'discover',
            'icon' => 'fa-solid fa-medal',
            'rotate_pages' => [1, 6],
            'params' => [
                'sort_by' => 'vote_average.desc',
                'vote_average.gte' => 7.8,
                'vote_count.gte' => 2500,
            ],
        ],

        'adrenalina-maxima' => [
            'slug' => 'adrenalina-maxima',
            'title' => 'Adrenalina Máxima',
            'subtitle' => 'Explosões, perseguições e cenas de ação do começo ao fim',
            'type' => 'discover',
            'icon' => 'fa-solid fa-bolt',
            'rotate_pages' => [1, 8],
            'params' => [
                'with_genres' => '28|12',
                'sort_by' => 'popularity.desc',
                'vote_average.gte' => 6.5,
                'vote_count.gte' => 500,
            ],
        ],

        'prepare-os-lencos' => [
            'slug' => 'prepare-os-lencos',
            'title' => 'Prepare os Lenços',
            'subtitle' => 'Emoção, superação e histórias que tocam o coração',
            'type' => 'discover',
            'icon' => 'fa-solid fa-heart-crack',
            'rotate_pages' => [1, 8],
            'params' => [
                'with_genres' => '18|10749',
                'sort_by' => 'popularity.desc',
                'vote_average.gte' => 7.2,
                'vote_count.gte' => 500,
            ],
        ],

        'para-assistir-a-noite' => [
            'slug' => 'para-assistir-a-noite',
            'title' => 'Para Assistir à Noite',
            'subtitle' => 'Suspense, mistério e terror para uma sessão inesquecível',
            'type' => 'discover',
            'icon' => 'fa-solid fa-moon',
            'rotate_pages' => [1, 8],
            'params' => [
                'with_genres' => '27|53|9648',
                'sort_by' => 'popularity.desc',
                'vote_average.gte' => 6.5,
                'vote_count.gte' => 400,
            ],
        ],

        'humor-garantido' => [
            'slug' => 'humor-garantido',
            'title' => 'Humor Garantido',
            'subtitle' => 'Comédias para relaxar e dar boas risadas',
            'type' => 'discover',
            'icon' => 'fa-solid fa-face-laugh-beam',
            'rotate_pages' => [1, 8],
            'params' => [
                'with_genres' => '35',
                'sort_by' => 'popularity.desc',
                'vote_average.gte' => 6.6,
                'vote_count.gte' => 500,
            ],
        ],

        'para-ver-em-familia' => [
            'slug' => 'para-ver-em-familia',
            'title' => 'Para Ver em Família',
            'subtitle' => 'Filmes para reunir todos no sofá',
            'type' => 'discover',
            'icon' => 'fa-solid fa-users',
            'rotate_pages' => [1, 6],
            'params' => [
                'with_genres' => '10751|16',
                'sort_by' => 'popularity.desc',
                'vote_average.gte' => 6.8,
                'vote_count.gte' => 400,
            ],
        ],

        'joias-escondidas' => [
            'slug' => 'joias-escondidas',
            'title' => 'Joias Escondidas',
            'subtitle' => 'Filmes excelentes que merecem muito mais reconhecimento',
            'type' => 'discover',
            'icon' => 'fa-solid fa-gem',
            'rotate_pages' => [1, 8],
            'params' => [
                'vote_average.gte' => 7.5,
                'vote_count.gte' => 100,
                'vote_count.lte' => 1500,
                'sort_by' => 'vote_average.desc',
            ],
        ],

        'curtidos-pela-critica' => [
            'slug' => 'curtidos-pela-critica',
            'title' => 'Curtidos pela Crítica',
            'subtitle' => 'Produções aclamadas por críticos e pelo público',
            'type' => 'discover',
            'icon' => 'fa-solid fa-trophy',
            'rotate_pages' => [1, 6],
            'params' => [
                'vote_average.gte' => 7.8,
                'vote_count.gte' => 1500,
                'sort_by' => 'vote_average.desc',
            ],
        ],

        'classicos-atemporais' => [
            'slug' => 'classicos-atemporais',
            'title' => 'Clássicos Atemporais',
            'subtitle' => 'Obras que marcaram gerações e continuam inesquecíveis',
            'type' => 'discover',
            'icon' => 'fa-solid fa-film',
            'rotate_pages' => [1, 6],
            'params' => [
                'primary_release_date.lte' => '1989-12-31',
                'vote_average.gte' => 7.2,
                'vote_count.gte' => 600,
                'sort_by' => 'vote_average.desc',
            ],
        ],

        'nostalgia-anos-90' => [
            'slug' => 'nostalgia-anos-90',
            'title' => 'Nostalgia Anos 90',
            'subtitle' => 'Os sucessos que marcaram uma geração',
            'type' => 'discover',
            'icon' => 'fa-solid fa-compact-disc',
            'rotate_pages' => [1, 6],
            'params' => [
                'primary_release_date.gte' => '1990-01-01',
                'primary_release_date.lte' => '1999-12-31',
                'vote_average.gte' => 6.8,
                'vote_count.gte' => 400,
                'sort_by' => 'popularity.desc',
            ],
        ],

        'cinema-pelo-mundo' => [
            'slug' => 'cinema-pelo-mundo',
            'title' => 'Cinema pelo Mundo',
            'subtitle' => 'Descubra grandes histórias produzidas fora de Hollywood',
            'type' => 'discover',
            'icon' => 'fa-solid fa-earth-americas',
            'rotate_pages' => [1, 8],
            'params' => [
                'without_original_language' => 'en',
                'vote_average.gte' => 7.0,
                'vote_count.gte' => 250,
                'sort_by' => 'popularity.desc',
            ],
        ],
    ],
];

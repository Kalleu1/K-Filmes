<?php

return [
    'featured' => [
        'harry-potter' => [
            'slug' => 'harry-potter',
            'label' => 'Harry Potter',
            'tmdb_collection_id' => 1241,
            'shader' => 'lumos-mist',
            'font_family' => 'Cinzel',
            'name' => 'O Mundo Bruxo de Harry Potter',
            'portal_tagline' => 'Oito anos de magia, mistério e memórias em Hogwarts',
            'epigraph' => '“A felicidade pode ser encontrada mesmo nas horas mais difíceis, se você lembrar de acender a luz.”',
            'theme_accent_rgb' => '234, 184, 72',
            'theme_secondary_rgb' => '124, 168, 224',
            'theme_dark_rgb' => '11, 14, 24',
            'ost_query' => "Hedwig's Theme John Williams",
            'ost_label' => "Hedwig's Theme",
            'unit_label' => 'Anos em Hogwarts',
            'ranks' => [
                'Carta a caminho',
                'Primeiranista',
                'Armada de Dumbledore',
                'Caça às Horcruxes',
                'Mestre das Relíquias',
            ],
        ],
        'duna' => [
            'slug' => 'duna',
            'label' => 'Duna',
            'tmdb_collection_id' => 726871,
            'shader' => 'spice-wind',
            'font_family' => 'Outfit',
            'name' => 'Crônicas de Arrakis — Duna',
            'portal_tagline' => 'Areia, especiaria e destino no planeta deserto',
            'epigraph' => '“O medo é o assassino da mente. Quem controla a especiaria, controla o universo.”',
            'theme_accent_rgb' => '230, 154, 74',
            'theme_secondary_rgb' => '64, 178, 255',
            'theme_dark_rgb' => '20, 14, 10',
            'ost_query' => "Paul's Dream Hans Zimmer",
            'ost_label' => "Paul's Dream",
            'unit_label' => 'Travessias no Deserto',
            'ranks' => [
                'Rumo a Arrakis',
                'Forasteiro',
                'Entre os Fremen',
                'Cavaleiro de Verme',
                "Muad'Dib",
            ],
        ],
    ],

    'curated' => [
        [
            'tmdb_collection_id' => 119,
            'title' => 'O Senhor dos Anéis',
            'tagline' => 'A jornada da Sociedade do Anel até a Montanha da Perdição',
            'unit_label' => 'Capítulos da Terra-Média',
        ],
        [
            'tmdb_collection_id' => 263,
            'title' => 'O Cavaleiro das Trevas',
            'tagline' => 'A trilogia de Gotham por Christopher Nolan',
            'unit_label' => 'Noites em Gotham',
        ],
        [
            'tmdb_collection_id' => 2344,
            'title' => 'Matrix',
            'tagline' => 'Pílula vermelha, código e a guerra fora da simulação',
            'unit_label' => 'Capítulos na Matrix',
        ],
        [
            'tmdb_collection_id' => 10,
            'title' => 'Star Wars',
            'tagline' => 'A trilogia clássica em uma galáxia muito, muito distante',
            'unit_label' => 'Episódios da Força',
        ],
        [
            'tmdb_collection_id' => 404609,
            'title' => 'John Wick',
            'tagline' => 'Vingança, honra e o submundo da Alta Cúpula',
            'unit_label' => 'Capítulos da Cúpula',
        ],
        [
            'tmdb_collection_id' => 10194,
            'title' => 'Toy Story',
            'tagline' => 'Amizade, infância e despedidas ao infinito e além',
            'unit_label' => 'Capítulos da Turma',
        ],
    ],

    'default_ranks' => [
        'Início da jornada',
        'Explorador',
        'Em maratona',
        'Quase lá',
        'Saga concluída',
    ],
];

<?php

/*
|--------------------------------------------------------------------------
| Demo catalog (local/demo environments only)
|--------------------------------------------------------------------------
|
| Translations are listed in the order: fr, en, es, de, ru.
|
*/

return [
    'categories' => [
        'starters' => [
            ['Entrées', 'Pour ouvrir l’appétit : salades, tartines et petites assiettes.'],
            ['Starters', 'To open the appetite: salads, toasts and small plates.'],
            ['Entrantes', 'Para abrir el apetito: ensaladas, tostas y platillos.'],
            ['Vorspeisen', 'Zum Appetitanregen: Salate, Brote und kleine Teller.'],
            ['Закуски', 'Чтобы разжечь аппетит: салаты, тосты и небольшие блюда.'],
        ],
        'mains' => [
            ['Plats', 'Des plats généreux pour tous les jours et les grandes tablées.'],
            ['Mains', 'Generous dishes for every day and for big gatherings.'],
            ['Platos principales', 'Platos generosos para el día a día y las grandes reuniones.'],
            ['Hauptgerichte', 'Großzügige Gerichte für jeden Tag und große Runden.'],
            ['Основные блюда', 'Сытные блюда на каждый день и для большой компании.'],
        ],
        'soups' => [
            ['Soupes', 'Chaudes ou froides, des soupes du monde entier.'],
            ['Soups', 'Hot or cold, soups from all over the world.'],
            ['Sopas', 'Calientes o frías, sopas de todo el mundo.'],
            ['Suppen', 'Heiß oder kalt – Suppen aus aller Welt.'],
            ['Супы', 'Горячие и холодные супы со всего мира.'],
        ],
        'desserts' => [
            ['Desserts', 'Gâteaux, tartes et douceurs pour finir en beauté.'],
            ['Desserts', 'Cakes, tarts and sweets to end on a high note.'],
            ['Postres', 'Pasteles, tartas y dulces para terminar a lo grande.'],
            ['Desserts', 'Kuchen, Tartes und Süßes für einen schönen Abschluss.'],
            ['Десерты', 'Пироги, тарты и сладости для красивого финала.'],
        ],
    ],

    'tags' => [
        'french' => ['cuisine', ['Cuisine française', 'French cuisine', 'Cocina francesa', 'Französische Küche', 'Французская кухня']],
        'spanish' => ['cuisine', ['Cuisine espagnole', 'Spanish cuisine', 'Cocina española', 'Spanische Küche', 'Испанская кухня']],
        'eastern-european' => ['cuisine', ['Cuisine d’Europe de l’Est', 'Eastern European cuisine', 'Cocina de Europa del Este', 'Osteuropäische Küche', 'Восточноевропейская кухня']],
        'vegetarian' => ['diet', ['Végétarien', 'Vegetarian', 'Vegetariano', 'Vegetarisch', 'Вегетарианское']],
        'vegan' => ['diet', ['Végan', 'Vegan', 'Vegano', 'Vegan', 'Веганское']],
        'summer' => ['occasion', ['Été', 'Summer', 'Verano', 'Sommer', 'Лето']],
    ],

    // key => [default unit, [[name, plural] x 5 locales]]
    'ingredients' => [
        'eggplant' => [null, [['aubergine', 'aubergines'], ['eggplant', 'eggplants'], ['berenjena', 'berenjenas'], ['Aubergine', 'Auberginen'], ['баклажан', 'баклажаны']]],
        'zucchini' => [null, [['courgette', 'courgettes'], ['zucchini', 'zucchini'], ['calabacín', 'calabacines'], ['Zucchini', 'Zucchini'], ['кабачок', 'кабачки']]],
        'red-pepper' => [null, [['poivron rouge', 'poivrons rouges'], ['red bell pepper', 'red bell peppers'], ['pimiento rojo', 'pimientos rojos'], ['rote Paprika', 'rote Paprika'], ['красный перец', 'красные перцы']]],
        'green-pepper' => [null, [['poivron vert', 'poivrons verts'], ['green bell pepper', 'green bell peppers'], ['pimiento verde', 'pimientos verdes'], ['grüne Paprika', 'grüne Paprika'], ['зелёный перец', 'зелёные перцы']]],
        'tomato' => [null, [['tomate', 'tomates'], ['tomato', 'tomatoes'], ['tomate', 'tomates'], ['Tomate', 'Tomaten'], ['помидор', 'помидоры']]],
        'onion' => [null, [['oignon', 'oignons'], ['onion', 'onions'], ['cebolla', 'cebollas'], ['Zwiebel', 'Zwiebeln'], ['луковица', 'луковицы']]],
        'garlic' => ['clove', [['ail', 'ail'], ['garlic', 'garlic'], ['ajo', 'ajos'], ['Knoblauch', 'Knoblauch'], ['чеснок', 'чеснок']]],
        'olive-oil' => ['ml', [['huile d’olive', 'huile d’olive'], ['olive oil', 'olive oil'], ['aceite de oliva', 'aceite de oliva'], ['Olivenöl', 'Olivenöl'], ['оливковое масло', 'оливковое масло']]],
        'thyme' => ['sprig', [['thym', 'thym'], ['thyme', 'thyme'], ['tomillo', 'tomillo'], ['Thymian', 'Thymian'], ['тимьян', 'тимьян']]],
        'basil' => ['bunch', [['basilic', 'basilic'], ['basil', 'basil'], ['albahaca', 'albahaca'], ['Basilikum', 'Basilikum'], ['базилик', 'базилик']]],
        'salt' => ['pinch', [['sel', 'sel'], ['salt', 'salt'], ['sal', 'sal'], ['Salz', 'Salz'], ['соль', 'соль']]],
        'black-pepper' => ['pinch', [['poivre noir', 'poivre noir'], ['black pepper', 'black pepper'], ['pimienta negra', 'pimienta negra'], ['schwarzer Pfeffer', 'schwarzer Pfeffer'], ['чёрный перец', 'чёрный перец']]],
        'cucumber' => [null, [['concombre', 'concombres'], ['cucumber', 'cucumbers'], ['pepino', 'pepinos'], ['Gurke', 'Gurken'], ['огурец', 'огурцы']]],
        'stale-bread' => ['g', [['pain rassis', 'pain rassis'], ['stale bread', 'stale bread'], ['pan duro', 'pan duro'], ['altbackenes Brot', 'altbackenes Brot'], ['чёрствый хлеб', 'чёрствый хлеб']]],
        'sherry-vinegar' => ['tbsp', [['vinaigre de Xérès', 'vinaigre de Xérès'], ['sherry vinegar', 'sherry vinegar'], ['vinagre de Jerez', 'vinagre de Jerez'], ['Sherry-Essig', 'Sherry-Essig'], ['хересный уксус', 'хересный уксус']]],
        'beetroot' => [null, [['betterave crue', 'betteraves crues'], ['raw beetroot', 'raw beetroots'], ['remolacha cruda', 'remolachas crudas'], ['rohe Rote Bete', 'rohe Rote Bete'], ['свёкла', 'свёклы']]],
        'cabbage' => ['g', [['chou blanc', 'chou blanc'], ['white cabbage', 'white cabbage'], ['col blanca', 'col blanca'], ['Weißkohl', 'Weißkohl'], ['белокочанная капуста', 'белокочанная капуста']]],
        'potato' => [null, [['pomme de terre', 'pommes de terre'], ['potato', 'potatoes'], ['patata', 'patatas'], ['Kartoffel', 'Kartoffeln'], ['картофелина', 'картофелины']]],
        'carrot' => [null, [['carotte', 'carottes'], ['carrot', 'carrots'], ['zanahoria', 'zanahorias'], ['Karotte', 'Karotten'], ['морковь', 'морковь']]],
        'beef' => ['g', [['bœuf à bouillir (paleron)', 'bœuf à bouillir (paleron)'], ['beef chuck', 'beef chuck'], ['carne de ternera para guisar', 'carne de ternera para guisar'], ['Suppenfleisch vom Rind', 'Suppenfleisch vom Rind'], ['говядина на кости', 'говядина на кости']]],
        'tomato-paste' => ['tbsp', [['concentré de tomate', 'concentré de tomate'], ['tomato paste', 'tomato paste'], ['concentrado de tomate', 'concentrado de tomate'], ['Tomatenmark', 'Tomatenmark'], ['томатная паста', 'томатная паста']]],
        'sour-cream' => ['g', [['crème aigre (smetana)', 'crème aigre (smetana)'], ['sour cream', 'sour cream'], ['nata agria', 'nata agria'], ['Schmand', 'Schmand'], ['сметана', 'сметана']]],
        'dill' => ['bunch', [['aneth', 'aneth'], ['dill', 'dill'], ['eneldo', 'eneldo'], ['Dill', 'Dill'], ['укроп', 'укроп']]],
        'bay-leaf' => ['piece', [['feuille de laurier', 'feuilles de laurier'], ['bay leaf', 'bay leaves'], ['hoja de laurel', 'hojas de laurel'], ['Lorbeerblatt', 'Lorbeerblätter'], ['лавровый лист', 'лавровые листья']]],
        'water' => ['l', [['eau', 'eau'], ['water', 'water'], ['agua', 'agua'], ['Wasser', 'Wasser'], ['вода', 'вода']]],
        'vinegar' => ['tbsp', [['vinaigre de vin', 'vinaigre de vin'], ['wine vinegar', 'wine vinegar'], ['vinagre de vino', 'vinagre de vino'], ['Weinessig', 'Weinessig'], ['винный уксус', 'винный уксус']]],
    ],
];

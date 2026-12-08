<?php

$saggar_copy = [
    'dinner-plate' => [
        'A wide plate with a low rim that keeps sauce on the plate and still stacks flat. Dishwasher and microwave safe.',
        [
            'The well is turned wide and almost flat, so a full dinner sits in it without crowding the rim. The rim lifts by about a centimetre, enough to stop gravy reaching the table and low enough for the plates to stack six high in a cupboard.',
            'The underside is trimmed back to a narrow foot that is left as raw Etruria Marl. It fires a dark brick red and feels slightly rough under the fingers, which is how you can tell the plate was made on a wheel and not pressed in a mould.',
            'Care: dishwasher and microwave safe. Sand the raw foot lightly with fine wet paper if it ever marks a table.',
        ],
    ],
    'side-plate' => [
        'A small plate for toast, cake or a cheese board for one. Dishwasher and microwave safe.',
        [
            'Thrown from the same clay as the dinner plate but with a softer, rounded rim that is easier to pick up with one hand. Most people buy them in pairs and end up using them more than the big plates.',
            'Because the side plate sits close to the bag wall of the kiln, the glaze tends to break thinner on its rim. Expect a fine line of brown clay showing through at the edge, strongest on celadon and shino.',
            'Care: dishwasher and microwave safe.',
        ],
    ],
    'breakfast-bowl' => [
        'A deep bowl with straight walls for porridge, cereal or a big soup. Dishwasher and microwave safe.',
        [
            'The walls rise almost straight from a wide base, so the bowl holds a lot for its footprint and does not tip when you lean a spoon on it. The 16cm size takes a generous ladle of soup; the 14cm is the porridge bowl.',
            'Glaze pools on the flat floor of the bowl and fires darker and glassier there. On tenmoku the pool turns almost black with fine brown streaks running up the wall.',
            'Care: dishwasher and microwave safe.',
        ],
    ],
    'pasta-bowl' => [
        'A shallow, broad bowl with a rim to push the last of the pasta against. Dishwasher and microwave safe.',
        [
            'Somewhere between a plate and a bowl: a flat well for a plate of pasta, risotto or a salad, and a curved wall high enough to hold a little broth. It is the shape we eat from most in the studio.',
            'The wide flat floor shows the throwing rings clearly under the glaze, a faint spiral from the centre that catches the light when the bowl is empty.',
            'Care: dishwasher and microwave safe.',
        ],
    ],
    'mug' => [
        'A straight mug with a pulled handle that takes three fingers. Dishwasher and microwave safe.',
        [
            'The handle is pulled from a lump of clay by hand rather than cut from a mould, so it is thick where your fingers hold it and thins out where it joins the body. There is room for three fingers, and the top of the handle sits level with the rim so the mug balances when full.',
            'The lower centimetre is left unglazed, which shows the red clay and gives the mug a grip on a wet draining board. The 300ml holds a standard tea; the 400ml takes a large coffee with milk.',
            'Care: dishwasher and microwave safe.',
        ],
    ],
    'yunomi' => [
        'A handleless tea cup, thrown thin at the lip and heavier at the foot. Dishwasher and microwave safe.',
        [
            'A yunomi is held in the palm, so the wall is thin and smooth at the top, where your lip goes, and thicker at the base so it stays cool enough to hold with green tea or a small coffee.',
            'Each cup has a trimmed foot ring that stands it off the table. The glaze stops just above it, and the glaze edge usually runs a little in the firing, so no two cups have the same line.',
            'Care: dishwasher and microwave safe. Let it cool before holding it if you use boiling water.',
        ],
    ],
    'serving-platter' => [
        'A 34cm oval platter for a roast, a whole fish or a table of small plates. Hand wash, microwave safe.',
        [
            'The platter is thrown as a round and then cut and pushed into an oval while the clay is still soft, which leaves a slight lift at each end. It is the largest piece that fits in the kiln and only a few come out of each firing.',
            'Because it is wide and thin, the platter shows the glaze at its most varied: thick pools in the middle, thin breaks at the rim and the occasional flash of orange where the flame touched it.',
            'Care: wash by hand, because its size makes it awkward in a dishwasher. Microwave safe if it fits.',
        ],
    ],
    'pouring-jug' => [
        'A 600ml jug with a pulled lip that pours without dripping. Dishwasher and microwave safe.',
        [
            'The lip is pulled with a wet finger while the clay is soft and then sharpened at the edge, which is what stops the last drop running down the side. It is the right size for milk at the table, gravy for four or a handful of flowers.',
            'The handle sits opposite the lip and is pulled the same way as the mug handle. Glaze gathers in the spout and fires darker, so the spout is always the strongest colour on the jug.',
            'Care: dishwasher and microwave safe.',
        ],
    ],
];

$saggar_shared = 'Every piece from a firing is a little different: glaze thickness, flashing and the colour of the clay change with where it sat in the kiln. The piece you receive comes from the same firing and glaze as the one you choose, not the one pictured.';

foreach ($saggar_copy as $slug => [$short, $paragraphs]) {
    $post = get_page_by_path($slug, OBJECT, 'product');
    if (!$post) {
        continue;
    }
    $product = wc_get_product($post->ID);
    $product->set_short_description($short);
    $product->set_description(implode("\n\n", array_merge($paragraphs, [$saggar_shared])));
    $product->save();
}

$settings = get_option('saggar_settings', []);
if (is_array($settings) && $settings) {
    if (($settings['letter_sign'] ?? '') === 'Ruth Ashby, potter') {
        $settings['letter_sign'] = 'Tom Ashby, potter';
    }
    if (isset($settings['faq'][0]['a']) && str_starts_with($settings['faq'][0]['a'], 'Plates, bowls and mugs, yes.')) {
        $settings['faq'][0]['a'] = 'Everything but the platter, yes. The platter is safer washed by hand because of its size. Every piece is microwave safe.';
    }
    update_option('saggar_settings', $settings);
}

delete_transient('saggar_catalog');

<?php
// Grade 9 Biology. Written for 2Netib; how the parts are used is described in ../README.md.
return [
    'code' => 'BIOL9',
    'summary' => 'Living things from the cell to the whole body, with examples from the highlands, the Rift Valley and the school garden.',
    'objectives' => [
        'Use the seven characteristics of life to decide whether something is alive.',
        'Compare plant and animal cells and explain what each part does.',
        'Explain diffusion, osmosis and active transport with everyday examples.',
        'Describe how the body digests food, moves blood and breathes.',
        'Give advice about healthy food and clean water, with biological reasons.',
        'Draw and label clearly, and draw a conclusion from an experiment.',
    ],
    'materials' => 'An exercise book with plain pages for drawings, a pencil and an eraser. Drawings are made in pencil and labelled in pen.',
    'weeks' => [
        1 => [
            'name' => 'Living things and how we order them',
            'about' => 'What all living things have in common, and how scientists name them.',
            'lessons' => [
                ['The characteristics of life', <<<'T'
                    A fire grows, moves and needs oxygen. Is it alive? To decide, we use seven characteristics, and a living thing has **all** of them.

                    1. Movement
                    2. Respiration: it releases energy from food
                    3. Sensitivity: it reacts to its surroundings
                    4. Growth
                    5. Reproduction
                    6. Excretion: it removes waste
                    7. Nutrition: it takes in or makes food

                    A fire has no cells, does not excrete and does not react. It is not alive. A seed in a dry jar seems dead, but give it water and it shows all seven: it was only resting.
                    T],
                ['Classification and scientific names', <<<'T'
                    There are more than a million named animals. To keep order, scientists put them into groups inside groups.

                    kingdom → phylum → class → order → family → genus → species

                    The further down, the more the members have in common. Members of one **species** can have fertile young together.

                    # Two names for each species
                    The scientific name consists of the genus, with a capital letter, and the species, with a small letter.

                    > Teff: *Eragrostis tef*
                    > The Ethiopian wolf: *Canis simensis*

                    The wolf shares the genus Canis with the dog. The name shows the relationship, and it is the same in every language.
                    T],
            ],
            'practice' => ['Living things', ['List the seven characteristics of life.', 'Is a car alive? Which characteristics are missing?', 'Order from large to small: family, kingdom, species, class.', 'Which two of these are most closely related: Canis simensis, Felis catus, Canis familiaris?', 'Why do scientists not simply use the everyday names?']],
            'homework' => ['Characteristics of life', 'Answer in full sentences.', 10, [
                ['Is a candle flame alive? Give two reasons.', 3, 'No. It has no cells and it does not react to its surroundings.', 'gave two characteristics that the flame lacks', [
                    ['Yes, because it moves, grows and needs oxygen.', 0, 'three characteristics are not enough. A living thing has all seven, and the flame has no cells.'],
                    ['No, because it is hot.', 1, 'the answer is right, but heat is no reason. Name characteristics of life that are missing.'],
                ]],
                ['What is the difference between respiration and breathing?', 3, 'Breathing moves air in and out. Respiration releases energy from food inside the cells.', 'kept two words apart that many people mix up', [
                    ['There is no difference.', 0, 'breathing moves air. Respiration happens in every cell and releases energy.'],
                ]],
                ['Write the scientific name of teff correctly.', 2, 'Eragrostis tef', 'used the capital and the small letter correctly', [
                    ['eragrostis Tef', 1, 'the genus takes the capital letter and the species the small one: Eragrostis tef.'],
                ]],
                ['Which group is larger, a family or a genus?', 2, 'A family. It contains several genera.', 'knew the order of the groups', [
                    ['A genus', 0, 'the order is family, genus, species: from the larger to the smaller group.'],
                ]],
            ], 'Find the scientific names of three plants that grow near your home.'],
        ],
        2 => [
            'name' => 'The microscope and the cell',
            'about' => 'The smallest unit of life, and the instrument that made it visible.',
            'lessons' => [
                ['Working with the microscope', <<<'T'
                    A light microscope has two lenses: the **eyepiece**, near your eye, and the **objective**, near the object.

                    total magnification = eyepiece × objective

                    > Example: An eyepiece of 10× and an objective of 40× give 400×.

                    # Step by step
                    1. Begin with the smallest objective.
                    2. Put the slide on the stage and look from the side while you move the lens down.
                    3. Look through the eyepiece and move the lens **away** from the slide until the picture is sharp.
                    4. Only then change to a larger objective.

                    # The size of the real thing
                    real size = size in the picture ÷ magnification. A cell that is 20 mm wide in a drawing of 400× is 0.05 mm wide.
                    T],
                ['Plant and animal cells', <<<'T'
                    All living things consist of cells.

                    # In both kinds of cell
                    - The **nucleus** controls the cell.
                    - The **cytoplasm** is the place of most reactions.
                    - The **cell membrane** decides what goes in and out.
                    - The **mitochondria** release energy in respiration.

                    # Only in plant cells
                    - The **cell wall** of cellulose gives a firm shape.
                    - The **chloroplasts** make food with the light of the sun.
                    - A large **vacuole** is filled with cell sap.

                    Not every plant cell has chloroplasts. The cells of a root live in the dark and have none.
                    T],
            ],
            'practice' => ['Cells and the microscope', ['An eyepiece of 10× and an objective of 10×: what is the magnification?', 'Draw a plant cell and label six parts.', 'Which part of the cell releases energy?', 'A cell is 30 mm wide in a picture of 600×. Find its real width.', 'Why has an onion cell no chloroplasts?']],
            'homework' => ['Cells', 'Make the drawing in pencil, at least half a page large.', 10, [
                ['Draw a plant cell and label its parts.', 4, "Cell wall, cell membrane, cytoplasm, nucleus, large vacuole, chloroplasts, mitochondria", 'labelled all parts and drew the wall outside the membrane', [
                    ["Cell wall, cytoplasm, nucleus, vacuole", 2, 'the cell membrane and the chloroplasts are missing. The membrane lies just inside the wall.'],
                    ["Cell membrane, cytoplasm, nucleus, mitochondria", 1, 'this is an animal cell. A plant cell also has a wall, chloroplasts and a large vacuole.'],
                ]],
                ['What does the cell membrane do?', 2, 'It controls what enters and leaves the cell.', 'used the word control: the membrane chooses', [
                    ['It gives the cell its firm shape.', 0, 'that is the cell wall. The membrane controls what enters and leaves.'],
                ]],
                ['The eyepiece is 10× and the objective 40×. Find the magnification.', 2, '10 × 40 = 400×', 'multiplied the two lenses', [
                    ['10 + 40 = 50×', 0, 'the magnifications are multiplied, not added.'],
                ]],
                ['Why do muscle cells have many mitochondria?', 2, 'They need a lot of energy, and mitochondria release it.', 'connected the structure with the work of the cell', [
                    ['Because they are big.', 0, 'size is not the reason. Muscles need much energy, and mitochondria release it.'],
                ]],
            ], 'Look at the skin of an onion against the light and describe the pattern that you see.'],
        ],
        3 => [
            'name' => 'Transport in and out of cells',
            'about' => 'Diffusion, osmosis and active transport.',
            'lessons' => [
                ['Diffusion', <<<'T'
                    Someone makes coffee in the kitchen, and soon you smell it in the whole house. The particles spread by themselves.

                    **Diffusion** is the movement of particles from a place of **high** concentration to a place of **low** concentration. It needs no energy from the cell.

                    # What makes it faster
                    - a higher temperature
                    - a greater difference in concentration
                    - a larger surface
                    - a shorter way

                    This is why the lungs have a huge surface and very thin walls. Oxygen diffuses from the air into the blood, and carbon dioxide the other way.
                    T],
                ['Osmosis and active transport', <<<'T'
                    **Osmosis** is the diffusion of **water** through a membrane that lets water pass but not larger particles. Water moves from where there is more water to where there is less, that is, from the weak to the strong solution.

                    > Example: Put a piece of potato in very salty water. Water leaves the cells, and the potato becomes soft. In pure water it takes up water and becomes hard.

                    This is why vegetables are sprinkled with water at the market, and why too much fertiliser can dry a plant out.

                    # Active transport
                    Sometimes a cell needs particles that are already more concentrated inside. It must pump them in against the difference, and that costs **energy**. Roots take up minerals in this way.
                    T],
            ],
            'practice' => ['Transport', ['Define diffusion in one sentence.', 'Why does sugar dissolve faster in hot tea?', 'What happens to a red blood cell in pure water?', 'Name two differences between osmosis and active transport.', 'Why do we not water plants with sea water?']],
            'homework' => ['Diffusion and osmosis', 'Use the words concentration and membrane where they fit.', 10, [
                ['What is diffusion?', 3, 'The movement of particles from a high to a low concentration.', 'gave the direction of the movement', [
                    ['The movement of particles from a low to a high concentration.', 1, 'the direction is the other way round: from high to low, as the smell of coffee spreads.'],
                    ['The movement of water.', 1, 'water alone would be osmosis. Diffusion holds for all particles.'],
                ]],
                ['A piece of potato lies in strong salt water for an hour. What happens, and why?', 3, 'It becomes soft and smaller, because water leaves the cells by osmosis.', 'gave the result and also the reason', [
                    ['It becomes bigger, because salt goes into the cells.', 0, 'the membrane keeps the salt out. Water leaves the cells, and the potato shrinks.'],
                    ['It becomes soft.', 1, 'this is what you see. The reason is missing: water leaves the cells by osmosis.'],
                ]],
                ['Which kind of transport needs energy?', 2, 'Active transport', 'remembered which one costs energy', [
                    ['Osmosis', 0, 'osmosis happens by itself. Only active transport needs energy.'],
                ]],
                ['Why do the lungs have thin walls?', 2, 'The way is short, so oxygen diffuses quickly.', 'connected thin walls with quick diffusion', [
                    ['So that they are light.', 0, 'weight is not the reason. A short way makes diffusion fast.'],
                ]],
            ], 'Put a raisin into water overnight and explain what you find in the morning.'],
        ],
        4 => [
            'name' => 'Food and nutrition',
            'about' => 'What food contains and what the body does with it.',
            'lessons' => [
                ['The nutrients', <<<'T'
                    Food gives us energy and material to grow. We need seven kinds of things from it.

                    - **Carbohydrates** give energy: injera, bread, potatoes.
                    - **Proteins** build and repair the body: lentils, beans, eggs, meat, milk.
                    - **Fats** store energy: oil, butter, nuts.
                    - **Vitamins** and **minerals** are needed in small amounts but protect us from disease.
                    - **Water** makes up more than half of the body.
                    - **Fibre** keeps the intestine working.

                    # When something is missing
                    Too little iron leads to anaemia: one feels weak and tired. Teff and lentils are good sources. Too little iodine makes the thyroid gland swell; this is why salt is iodised.
                    T],
                ['A balanced meal, and testing food', <<<'T'
                    A **balanced diet** contains all nutrients in the right amount. Injera with shiro and vegetables is a good example: carbohydrates from the injera, protein from the chickpeas, vitamins from the vegetables.

                    What the right amount is depends on age, work and health. A child who grows needs more protein for each kilogram than an adult.

                    # Food tests
                    - **Starch**: iodine solution turns from brown to blue-black.
                    - **Simple sugar**: heat with Benedict's solution; it turns from blue to orange-red.
                    - **Protein**: Biuret solution turns from blue to purple.
                    - **Fat**: it leaves a clear, greasy spot on paper.
                    T],
            ],
            'practice' => ['Nutrition', ['Name a local food for each: carbohydrate, protein, fat, vitamin.', 'What does iodine solution show?', 'Why does a pregnant woman need more iron?', 'Plan a balanced lunch without meat.', 'Why do we need fibre, although we cannot digest it?']],
            'link' => ['World Health Organization: health topics', 'https://www.who.int/health-topics', 'Look for the page about nutrition.'],
            'homework' => ['Food and nutrition', 'Use foods that your family really eats.', 10, [
                ['Name one food for each: energy, growth, protection from disease.', 3, "Energy: injera\nGrowth: lentils\nProtection: oranges", 'chose a fitting food for all three', [
                    ["Energy: oranges\nGrowth: injera\nProtection: lentils", 0, 'think of the nutrients: carbohydrates give energy, proteins build the body and vitamins protect.'],
                    ["Energy: injera\nGrowth: butter\nProtection: oranges", 2, 'butter is fat and stores energy. For growth we need protein, for example from lentils.'],
                ]],
                ['A drop of iodine solution on a potato turns blue-black. What does this show?', 2, 'The potato contains starch.', 'read the result of the test correctly', [
                    ['The potato contains sugar.', 0, 'iodine solution shows starch. For sugar we use Benedict\'s solution.'],
                ]],
                ['A girl is often tired and pale. Which mineral may be missing, and which food helps?', 3, 'Iron. Teff, lentils and green vegetables help.', 'named the mineral and useful foods', [
                    ['Calcium. She should drink milk.', 0, 'calcium is for bones and teeth. Tired and pale points to too little iron.'],
                    ['Iron', 2, 'the mineral is right. The food is missing, for example teff or lentils.'],
                ]],
                ['Is a meal of only pasta balanced? Explain.', 2, 'No, it gives mostly carbohydrates. Protein and vitamins are missing.', 'said what is missing and not only no', [
                    ['Yes, because one gets full.', 0, 'a full stomach is not enough: protein, vitamins and minerals are missing.'],
                ]],
            ], 'Write down everything you eat in one day and mark what is missing.'],
        ],
        5 => [
            'name' => 'Digestion',
            'about' => 'The way of the food through the body.',
            'lessons' => [
                ['The way of the food', <<<'T'
                    Food is useless to a muscle as long as it lies in the stomach. **Digestion** breaks large molecules into small ones that can pass into the blood.

                    1. **Mouth**: teeth cut the food; saliva begins to break down starch.
                    2. **Oesophagus**: muscles push the food down.
                    3. **Stomach**: acid kills many germs, and pepsin begins to break down protein.
                    4. **Small intestine**: here digestion is completed, and the nutrients pass into the blood.
                    5. **Large intestine**: water is taken back.
                    6. **Rectum and anus**: what is left leaves the body.

                    The **liver** makes bile, which breaks fat into small drops. The **pancreas** makes several enzymes.
                    T],
                ['Enzymes and absorption', <<<'T'
                    An **enzyme** is a protein that speeds up a reaction. Each enzyme fits only one kind of molecule, as a key fits one lock.

                    - **Amylase** breaks starch into sugar.
                    - **Protease** breaks protein into amino acids.
                    - **Lipase** breaks fat into fatty acids and glycerol.

                    Chew a piece of bread for two minutes: it begins to taste sweet. That is amylase at work.

                    Too much heat destroys an enzyme. It works best at about 37 °C.

                    # The villi
                    The wall of the small intestine is covered with tiny fingers, the **villi**. They make the surface very large, their walls are thin, and they contain many blood vessels. All three help to take up nutrients quickly.
                    T],
            ],
            'practice' => ['Digestion', ['Put in order: stomach, mouth, large intestine, oesophagus, small intestine.', 'Which enzyme breaks down protein?', 'Why does bread taste sweet after long chewing?', 'What does bile do?', 'Name three ways in which villi are suited to their work.']],
            'homework' => ['Digestion', 'A labelled sketch may replace the text in question 1.', 10, [
                ['Describe the way of a piece of bread through the body.', 4, "Mouth, oesophagus, stomach, small intestine, large intestine, rectum, anus", 'kept the right order from the mouth to the end', [
                    ["Mouth, stomach, oesophagus, large intestine, small intestine", 1, 'the oesophagus comes before the stomach, and the small intestine before the large one.'],
                    ["Mouth, oesophagus, stomach, liver, small intestine, large intestine, anus", 3, 'food does not pass through the liver. The liver only sends bile into the small intestine.'],
                ]],
                ['What does amylase do?', 2, 'It breaks starch into sugar.', 'named both the starch and the sugar', [
                    ['It breaks down protein.', 0, 'protease does that. Amylase works on starch.'],
                ]],
                ['How do the villi help to take up food?', 2, 'They give a very large surface.', 'found the main point, the large surface', [
                    ['They push the food forward.', 0, 'the muscles do that. The villi enlarge the surface.'],
                ]],
                ['Why does an enzyme stop working when it is boiled?', 2, 'Heat changes its shape, so it no longer fits.', 'explained it with the shape of the enzyme', [
                    ['Heat kills it.', 1, 'an enzyme is not alive and cannot be killed. Heat changes its shape.'],
                ]],
            ], 'Find out why some adults cannot digest milk well.'],
        ],
        6 => [
            'name' => 'Blood and circulation',
            'about' => 'The heart, the vessels and what the blood carries.',
            'lessons' => [
                ['The heart and the vessels', <<<'T'
                    The heart is a double pump. The **right** side sends blood to the lungs, the **left** side sends it to the rest of the body.

                    right atrium → right ventricle → lungs → left atrium → left ventricle → body → right atrium

                    The wall of the left ventricle is thicker, because it must push the blood much further.

                    # Three kinds of vessels
                    - **Arteries** lead away from the heart. Their walls are thick and elastic.
                    - **Veins** lead back to the heart. Valves stop the blood from flowing backwards.
                    - **Capillaries** are so thin that oxygen and food pass through their walls.

                    Left and right in a picture are those of the person drawn, not yours.
                    T],
                ['What blood consists of', <<<'T'
                    - **Red blood cells** carry oxygen with haemoglobin, which contains iron.
                    - **White blood cells** fight germs.
                    - **Platelets** close a wound.
                    - **Plasma** is the liquid. It carries food, carbon dioxide, urea and heat.

                    # The pulse
                    Each beat of the heart sends a wave through the arteries. Feel it at your wrist with two fingers, count for 30 seconds and double the number.

                    > Example: 36 beats in 30 s are 72 beats per minute.

                    People who live in the highlands have more red blood cells than people at the coast, or use their oxygen better, because the air holds less oxygen. This is one reason why runners train in places like Bekoji.
                    T],
            ],
            'practice' => ['Circulation', ['Put in order, starting with the right atrium: lungs, left ventricle, body, right ventricle, left atrium.', 'Give two differences between arteries and veins.', 'Which part of the blood carries oxygen?', '41 beats in 30 seconds: what is the pulse per minute?', 'Why does the pulse rise when you run?']],
            'homework' => ['Heart and blood', 'Measure your own pulse for question 4.', 10, [
                ['Describe the way of the blood from the right atrium back to it.', 4, "Right atrium, right ventricle, lungs, left atrium, left ventricle, body, right atrium", 'followed the blood through both halves of the heart', [
                    ["Right atrium, left atrium, lungs, left ventricle, body", 1, 'blood cannot go directly from the right to the left side. It first goes through the lungs.'],
                    ["Right atrium, right ventricle, body, left atrium, left ventricle, lungs", 2, 'the right side pumps to the lungs, the left side to the body. You exchanged the two.'],
                ]],
                ['Why is the wall of the left ventricle thicker?', 2, 'It pumps the blood through the whole body.', 'linked the thick wall to the long way', [
                    ['Because the heart is on the left.', 0, 'the position is not the reason. The left ventricle must push blood through the whole body.'],
                ]],
                ['What do white blood cells do?', 2, 'They fight germs.', 'knew the task of the white blood cells', [
                    ['They carry oxygen.', 0, 'the red blood cells carry oxygen. The white ones fight germs.'],
                ]],
                ['Your pulse is 70 at rest and 130 after running. Explain.', 2, 'The muscles need more oxygen and sugar, so the heart beats faster.', 'gave the need of the muscles as the reason', [
                    ['Because one is tired.', 0, 'being tired is no explanation. The muscles need more oxygen, and the blood brings it.'],
                ]],
            ], 'Measure how many minutes your pulse needs to come down again after running.'],
        ],
        7 => [
            'name' => 'Breathing and respiration',
            'about' => 'How oxygen comes in, and what the cells do with it.',
            'lessons' => [
                ['The lungs', <<<'T'
                    Air passes through the nose, the **trachea** and the **bronchi** into the lungs. At the end are about 300 million tiny sacs, the **alveoli**.

                    # Breathing in
                    The diaphragm moves down and the ribs move up. The chest becomes larger, the pressure falls, and air flows in. The lungs have no muscles of their own.

                    # Gas exchange
                    In the alveoli, oxygen diffuses into the blood and carbon dioxide out of it. They are suited to this:

                    - together they have a surface about as large as half a tennis court
                    - their walls are only one cell thick
                    - a net of capillaries surrounds them
                    - they are moist
                    T],
                ['Respiration in the cells', <<<'T'
                    glucose + oxygen → carbon dioxide + water + energy

                    This is **aerobic respiration**. It happens in the mitochondria of every cell, day and night, in animals **and** in plants.

                    # Without enough oxygen
                    In a sprint the blood cannot bring oxygen quickly enough. The muscles then use **anaerobic respiration**: glucose becomes lactic acid. It gives much less energy, and the muscles begin to hurt.

                    Yeast does something similar and makes alcohol and carbon dioxide. The gas makes dough rise and gives injera its eyes.

                    > Test: Breathe through a straw into lime water. It turns milky because of the carbon dioxide.
                    T],
            ],
            'practice' => ['Breathing', ['Order: alveoli, nose, bronchi, trachea.', 'What does the diaphragm do when you breathe in?', 'Write the word equation of aerobic respiration.', 'Give two differences between aerobic and anaerobic respiration.', 'Why do people breathe faster on a high mountain?']],
            'homework' => ['Breathing and respiration', 'Question 3 needs a word equation, not chemical formulas.', 10, [
                ['What happens in the chest when you breathe in?', 3, 'The diaphragm moves down, the ribs move up, the chest becomes larger and air flows in.', 'explained why the air flows in', [
                    ['The lungs suck in air with their muscles.', 0, 'the lungs have no muscles. The diaphragm and the ribs enlarge the chest.'],
                    ['The diaphragm moves up and air flows in.', 1, 'the diaphragm moves down; this makes the chest larger.'],
                ]],
                ['Give two ways in which alveoli are suited to gas exchange.', 2, 'Large surface and thin walls.', 'gave two different features', [
                    ['They are round and many.', 1, 'many means a large surface, which is right. For the second point: their walls are very thin.'],
                ]],
                ['Write the word equation of aerobic respiration.', 3, 'glucose + oxygen → carbon dioxide + water + energy', 'put all five words in the right place', [
                    ['carbon dioxide + water → glucose + oxygen', 0, 'this is photosynthesis. Respiration goes the other way and releases energy.'],
                    ['glucose + oxygen → carbon dioxide + energy', 2, 'water is missing on the right side.'],
                ]],
                ['Do plants respire at night?', 2, 'Yes. All living cells respire all the time.', 'remembered that plants respire too', [
                    ['No, they only do photosynthesis.', 0, 'plants respire day and night. Photosynthesis is added while there is light.'],
                ]],
            ], 'Count your breaths per minute at rest and after climbing stairs, and compare them with your pulse.'],
        ],
        8 => [
            'name' => 'Photosynthesis',
            'about' => 'How plants make the food on which nearly all life depends.',
            'lessons' => [
                ['Food from light', <<<'T'
                    A small seed becomes a tree of a thousand kilograms. Where does the mass come from? Not from the soil, as people believed for a long time, but mostly from **air** and **water**.

                    carbon dioxide + water → glucose + oxygen (with light and chlorophyll)

                    **Chlorophyll** is the green substance in the chloroplasts. It takes in the light.

                    # What becomes of the glucose
                    - It gives energy in respiration.
                    - It is stored as starch.
                    - It becomes cellulose for the cell walls.
                    - With minerals from the soil it becomes protein.
                    T],
                ['Testing a leaf, and what limits a plant', <<<'T'
                    # Is there starch in the leaf?
                    1. Put the leaf in boiling water for a minute.
                    2. Warm it in alcohol in a water bath, never over an open flame. The green colour leaves.
                    3. Rinse it and add iodine solution. Blue-black shows starch.

                    A leaf that was covered with black paper for two days stays brown. Without light no starch is made.

                    # Limiting factors
                    Photosynthesis is only as fast as the factor that is most lacking: light, carbon dioxide or warmth. In the shade more water does not help. In a greenhouse farmers can improve all three.
                    T],
            ],
            'practice' => ['Photosynthesis', ['Write the word equation of photosynthesis.', 'What is chlorophyll for?', 'Why is the leaf boiled in alcohol?', 'Name three things a plant does with glucose.', 'A plant stands in bright light but in the cold. What limits it?']],
            'homework' => ['Photosynthesis', 'Think about question 3 as a scientist: what is compared with what?', 10, [
                ['Write the word equation of photosynthesis.', 3, 'carbon dioxide + water → glucose + oxygen', 'put both sides in the right order', [
                    ['glucose + oxygen → carbon dioxide + water', 0, 'this is respiration. Photosynthesis goes the other way round.'],
                    ['oxygen + water → glucose + carbon dioxide', 1, 'you exchanged the two gases. Plants take in carbon dioxide and give off oxygen.'],
                ]],
                ['From where does a tree get most of its mass?', 2, 'From carbon dioxide in the air and from water.', 'gave the answer that surprised scientists for a long time', [
                    ['From the soil.', 0, 'the soil gives only small amounts of minerals. The mass comes from air and water.'],
                ]],
                ['One leaf is covered with black paper and another is not. What does this experiment test?', 3, 'Whether light is needed. Everything else is the same for both leaves.', 'saw that only one thing may be different', [
                    ['Whether the leaf needs air.', 0, 'the paper keeps out the light. The experiment tests whether light is needed.'],
                    ['Whether light is needed.', 2, 'that is right. Add why the uncovered leaf is needed: for a comparison.'],
                ]],
                ['Why are most leaves broad and thin?', 2, 'They catch much light, and the gases have a short way.', 'gave a reason for broad and a reason for thin', [
                    ['So that they fall easily.', 0, 'broad leaves catch more light, and in thin leaves the gases have a short way.'],
                ]],
            ], 'Cover a part of a leaf in the garden for three days and describe the difference.'],
        ],
        9 => [
            'name' => 'Germs and health',
            'about' => 'How diseases spread, and how we stop them.',
            'lessons' => [
                ['How diseases spread', <<<'T'
                    A **pathogen** is a germ that causes a disease. There are four main kinds: bacteria, viruses, fungi and protozoa.

                    - Cholera (bacteria) spreads through dirty water.
                    - Tuberculosis (bacteria) and influenza (a virus) spread through the air.
                    - Malaria (protozoa) is carried by the Anopheles mosquito.
                    - Ringworm (a fungus) spreads from skin to skin.

                    # Breaking the chain
                    - Wash your hands with soap before eating and after the toilet.
                    - Boil or filter water that may not be clean.
                    - Sleep under a net where there is malaria, and remove standing water.
                    - Get vaccinated.

                    Antibiotics act against bacteria only. They do nothing against a virus.
                    T],
            ],
        ],
        10 => [
            'name' => 'Ecosystems',
            'about' => 'How living things depend on each other and on their place.',
            'lessons' => [
                ['Food chains and food webs', <<<'T'
                    An **ecosystem** consists of all the living things in a place together with the water, soil, air and light.

                    > Grass → giant mole-rat → Ethiopian wolf

                    The arrow means "is eaten by" and shows where the energy goes. Grass is the **producer**. The mole-rat is the primary and the wolf the secondary **consumer**. **Decomposers** such as fungi turn dead material into minerals again.

                    # Energy is lost at every step
                    Only about a tenth of the energy reaches the next step. The rest is used for movement and heat. This is why the Bale Mountains can feed thousands of mole-rats but only a few hundred wolves.
                    T],
            ],
        ],
    ],
    'quizzes' => [
        'first' => ['Quiz 1: cells and transport', [
            ['mc', 'Which part is found in plant cells but not in animal cells?', 'cell wall', ['nucleus', 'cell membrane', 'mitochondria'], 'The wall of cellulose gives plant cells a firm shape.'],
            ['num', 'An eyepiece of 10× and an objective of 40×: what is the magnification?', 400, 50, 'Multiply the two.'],
            ['tf', 'Osmosis needs energy from the cell.', false, 'Water moves by itself. Active transport needs energy.'],
            ['mc', 'Particles diffuse', 'from high to low concentration', ['from low to high concentration', 'only in water', 'only in living cells'], 'Think of the smell of coffee.'],
            ['sa', 'Which part of the cell controls it?', ['nucleus', 'the nucleus'], 'membrane', 'The nucleus.'],
        ]],
        'exam' => ['Mid-semester examination', [
            ['mc', 'Which of these is a characteristic of all living things?', 'excretion', ['photosynthesis', 'walking', 'blood'], 'All living things remove waste.'],
            ['mc', 'Which part of the cell releases energy?', 'mitochondria', ['nucleus', 'vacuole', 'cell wall'], 'Respiration happens there.'],
            ['num', 'A cell is 40 mm wide in a picture of 400×. What is its real width in mm?', 0.1, 16000, '40 ÷ 400.'],
            ['mc', 'A piece of potato lies in strong salt water. What happens?', 'It loses water.', ['It takes up water.', 'It takes up salt and grows.', 'Nothing.'], 'Water moves to the stronger solution.'],
            ['mc', 'Which food gives mainly protein?', 'lentils', ['oil', 'injera', 'oranges'], 'Beans and lentils are rich in protein.'],
            ['mc', 'Which mineral prevents anaemia?', 'iron', ['iodine', 'calcium', 'sodium'], 'Haemoglobin contains iron.'],
            ['tf', 'Iodine solution turns blue-black when starch is present.', true, 'This is the test for starch.'],
            ['sa', 'Which enzyme breaks starch into sugar?', ['amylase'], 'protease', 'Amylase, for example in saliva.'],
            ['mc', 'Where do most nutrients pass into the blood?', 'in the small intestine', ['in the stomach', 'in the large intestine', 'in the mouth'], 'The villi give it a very large surface.'],
            ['tf', 'Food passes through the liver on its way.', false, 'The liver only sends bile into the small intestine.'],
        ]],
        'second' => ['Quiz 2: blood and breathing', [
            ['mc', 'Which vessels lead blood away from the heart?', 'arteries', ['veins', 'capillaries', 'valves'], 'Arteries: away.'],
            ['num', 'You count 38 beats in 30 seconds. What is the pulse per minute?', 76, 38, 'Double the number.'],
            ['mc', 'What do red blood cells carry?', 'oxygen', ['germs', 'urea', 'bile'], 'With haemoglobin.'],
            ['tf', 'The diaphragm moves down when you breathe in.', true, 'The chest becomes larger.'],
            ['mc', 'What do muscles make when there is too little oxygen?', 'lactic acid', ['oxygen', 'starch', 'glucose'], 'This is anaerobic respiration.'],
        ]],
        'next' => ['Quiz 3: photosynthesis', [
            ['mc', 'Which gas do plants take in for photosynthesis?', 'carbon dioxide', ['oxygen', 'nitrogen', 'hydrogen'], 'They give off oxygen.'],
            ['sa', 'What is the green substance in leaves called?', ['chlorophyll'], 'chloroplast', 'Chlorophyll takes in the light.'],
            ['tf', 'Plants respire only during the day.', false, 'They respire all the time.'],
            ['mc', 'In which form do plants store glucose?', 'starch', ['protein', 'chlorophyll', 'oil only'], 'Iodine solution shows it.'],
        ]],
    ],
    'announcements' => [
        ['w1', 'Welcome to Grade 9 Biology', "This semester we go from the single cell to the whole body. You need an exercise book with plain pages, because we draw a lot.\n\nYou do not have to be an artist. A good biological drawing is large, simple and labelled.", ''],
        ['w5', 'Mid-semester examination: how to prepare', "The examination is next week and covers weeks 1 to 5. Practise the drawing of the plant cell, the food tests and the way of the food.\n\nExplain a topic to somebody in your family. If you can do that without your book, you know it.", ''],
        ['w7', 'Measuring the pulse in the school yard', "In our next lesson we measure the pulse before and after running. Wear shoes you can run in. If you are ill or may not do sport, tell me before; you will be our timekeeper.", ''],
        ['-1', 'Please cover a leaf', "For the starch test we need leaves that were in the dark for two days. Please cover one leaf in the school garden with black paper after the lesson, and write the name of your group on the paper.", ''],
    ],
    'threads' => [
        ['student001', ['s', -2, 15, "I have been ill and could not finish the homework about breathing. May I have some more days?"], ['t', -2, 17, "Get well soon, {name}. I have given you three more days; the new date is on your homework page. Question 1 is easier if you put your hand on your ribs while you breathe."]],
        ['student022', ['s', -8, 16, "Is the left ventricle on the left side of the picture or on the right?"], ['t', -8, 18, "On the right side of the picture. Imagine that the person in the picture is looking at you: their left is on your right."]],
    ],
];

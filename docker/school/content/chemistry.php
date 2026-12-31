<?php
// Grade 9 Chemistry. Written for 2Netib; how the parts are used is described in ../README.md.
return [
    'code' => 'CHEM9',
    'summary' => 'What matter is made of: atoms, the periodic table, bonds and the first chemical equations.',
    'objectives' => [
        'Work safely, and know what each warning sign means.',
        'Tell elements, compounds and mixtures apart, and separate a mixture.',
        'Describe the structure of an atom and find it in the periodic table.',
        'Explain ionic and covalent bonds with the outer electrons.',
        'Write formulas and balance simple equations.',
    ],
    'materials' => 'An exercise book and a copy of the periodic table. Long hair is tied back in every practical lesson.',
    'weeks' => [
        1 => [
            'name' => 'Chemistry and safe work',
            'about' => 'What chemists do, and how to come home from a laboratory in good health.',
            'lessons' => [
                ['What chemistry is about', <<<'T'
                    Chemistry asks what things are made of and how they change into something else.

                    # Physical or chemical change?
                    - In a **physical change** no new substance appears. Ice melts, sugar dissolves, paper is torn.
                    - In a **chemical change** a new substance appears. Wood burns, iron rusts, milk turns sour.

                    Signs of a chemical change are a new colour, a gas, a new smell, heat or light. One sign alone is no proof: boiling water also makes bubbles, but the steam is still water.

                    You meet chemistry every day: in soap, in medicine, in fertiliser, and in the bread or injera that rises before it is baked.
                    T],
                ['Safety in the laboratory', <<<'T'
                    Accidents happen in a few seconds. These rules prevent most of them.

                    1. Never taste a substance, and never smell it directly. Fan the gas towards you with your hand.
                    2. Wear safety glasses when you heat something.
                    3. Point the mouth of a test tube away from people.
                    4. Always pour acid **into water**, slowly, and never water into acid. The other way round the acid can boil and splash.
                    5. Tell the teacher at once if something breaks or spills.

                    # First help
                    If something gets into your eyes or on your skin, rinse with a lot of clean water for at least ten minutes. Do this first, then call for help.
                    T],
            ],
            'practice' => ['Changes and safety', ['Physical or chemical: a candle burns, water freezes, an egg is boiled, salt dissolves?', 'Give three signs of a chemical change.', 'Why do we pour acid into water and not water into acid?', 'What do you do first if a drop of acid falls on your hand?']],
            'homework' => ['Physical and chemical changes', 'Give a reason for every answer.', 10, [
                ['Is rusting a physical or a chemical change?', 3, 'Chemical: iron and oxygen form a new substance, rust.', 'named the new substance that appears', [
                    ['Physical, because it is still iron.', 0, 'rust is a new substance, iron oxide. It is red-brown and breaks easily; iron does not.'],
                    ['Chemical.', 1, 'the answer is right, but the reason is missing.'],
                ]],
                ['Is dissolving sugar in tea a physical or a chemical change?', 3, 'Physical: the sugar is still there. If the water evaporates, it comes back.', 'explained how to get the sugar back', [
                    ['Chemical, because the sugar disappears.', 0, 'the sugar has not disappeared; you can taste it. Evaporate the water and you get it back.'],
                ]],
                ['Name two signs of a chemical change.', 2, 'A new colour and a gas.', 'chose two clear signs', [
                    ['It gets bigger and heavier.', 0, 'size is no sign of a new substance. Look for a colour, a gas, a smell or heat.'],
                ]],
                ['How do you dilute an acid safely?', 2, 'Pour the acid slowly into the water and stir.', 'got the order of acid and water right', [
                    ['Pour water into the acid and stir.', 0, 'this is dangerous: the acid can boil and splash. Always pour acid into water.'],
                ]],
            ], 'Look for three chemical changes in your kitchen.'],
        ],
        2 => [
            'name' => 'Matter and mixtures',
            'about' => 'Elements, compounds and mixtures, and how to take a mixture apart.',
            'lessons' => [
                ['Elements, compounds and mixtures', <<<'T'
                    - An **element** consists of one kind of atom: iron, oxygen, gold.
                    - A **compound** consists of two or more elements that are joined in a fixed ratio: water, salt, sugar.
                    - A **mixture** contains several substances that are not joined: air, soil, tea with sugar.

                    A compound behaves quite differently from its elements. Sodium is a metal that reacts violently with water, chlorine is a poisonous gas. Together they form sodium chloride, which we eat every day.

                    # Two kinds of mixture
                    In a **homogeneous** mixture you cannot see the parts, as in salt water. In a **heterogeneous** mixture you can, as in sand and stones.
                    T],
                ['Separating mixtures', <<<'T'
                    To take a mixture apart, look for a property in which the parts differ.

                    - **Filtration**: the size of the particles. Sand stays in the filter, water passes.
                    - **Evaporation**: the salt stays when the water has gone.
                    - **Distillation**: the boiling point. The steam is cooled and collected.
                    - **A magnet**: iron out of sand.
                    - **Chromatography**: how far colours travel on wet paper.

                    > Example: Salt mixed with sand. Add water: the salt dissolves, the sand does not. Filter: the sand stays behind. Let the water evaporate: the salt remains.
                    T],
            ],
            'practice' => ['Mixtures', ['Element, compound or mixture: copper, sea water, carbon dioxide, soil?', 'How do you separate iron filings from sulphur?', 'How do you get drinking water from salt water?', 'Why is air a mixture and not a compound?', 'Plan how to separate a mixture of salt, sand and iron.']],
            'homework' => ['Elements, compounds and mixtures', 'Short sentences are enough, but give your reasons.', 10, [
                ['Sort: gold, water, air, table salt.', 3, "Element: gold\nCompounds: water, table salt\nMixture: air", 'sorted all four, and air is the difficult one', [
                    ["Elements: gold, air\nCompounds: water, table salt", 2, 'air contains nitrogen, oxygen and other gases that are not joined. It is a mixture.'],
                ]],
                ['How do you separate sand and salt?', 3, "Add water, filter off the sand, then let the water evaporate.", 'put the three steps in the right order', [
                    ["Filter it.", 1, 'dry salt and sand do not pass a filter. Dissolve the salt first, filter, then evaporate the water.'],
                    ["Add water and filter.", 2, 'the sand is separated now, but the salt is still in the water. One step is missing.'],
                ]],
                ['Which property does distillation use?', 2, 'The different boiling points.', 'named the property and not only the method', [
                    ['The size of the particles.', 0, 'that is filtration. Distillation uses the boiling point.'],
                ]],
                ['How does a compound differ from a mixture?', 2, 'In a compound the elements are joined in a fixed ratio. In a mixture they are not joined.', 'mentioned the fixed ratio', [
                    ['A compound has more parts.', 0, 'the number of parts does not matter. In a compound they are chemically joined in a fixed ratio.'],
                ]],
            ], 'Write the name of the colours that you find when you put a spot of black ink on wet paper.'],
        ],
        3 => [
            'name' => 'Structure of the atom',
            'about' => 'Protons, neutrons and electrons, and how many of each.',
            'lessons' => [
                ['Inside the atom', <<<'T'
                    An atom has a tiny **nucleus** in the middle and **electrons** around it.

                    - **Protons** carry a positive charge and sit in the nucleus.
                    - **Neutrons** carry no charge and sit in the nucleus.
                    - **Electrons** carry a negative charge and move in shells around it.

                    If the nucleus were as large as a bean in the middle of a football field, the electrons would be at the edge. Most of the atom is empty.

                    # Two numbers
                    The **atomic number** is the number of protons. It decides which element it is. The **mass number** is protons plus neutrons.

                    > Example: Sodium has atomic number 11 and mass number 23. It has 11 protons, 11 electrons and 23 − 11 = 12 neutrons.
                    T],
                ['Electron shells', <<<'T'
                    Electrons fill the shells from the inside to the outside. The first shell holds 2 electrons, the second 8, and for the first 20 elements the third also takes 8.

                    > Carbon (6): 2, 4
                    > Oxygen (8): 2, 6
                    > Sodium (11): 2, 8, 1
                    > Calcium (20): 2, 8, 8, 2

                    The electrons in the outermost shell are the **valence electrons**. They decide how an atom reacts.

                    # Isotopes
                    Atoms of one element can have different numbers of neutrons. Carbon-12 and carbon-14 both have 6 protons, but 6 and 8 neutrons. They are **isotopes** and react in the same way.
                    T],
            ],
            'practice' => ['Atoms', ['How many neutrons has an atom with atomic number 17 and mass number 35?', 'Write the electron arrangement of nitrogen (7), magnesium (12) and chlorine (17).', 'An atom has 13 protons and 14 neutrons. Give its mass number and its name.', 'Draw an atom of oxygen.', 'What is the same in all isotopes of an element?']],
            'link' => ['PhET: build an atom', 'https://phet.colorado.edu/en/simulations/build-an-atom', 'Put protons, neutrons and electrons together and see which element you get.'],
            'homework' => ['Structure of the atom', 'Draw question 2 with a pencil and label it.', 10, [
                ['An atom has atomic number 15 and mass number 31. How many protons, neutrons and electrons has it?', 3, "15 protons\n31 − 15 = 16 neutrons\n15 electrons", 'found the neutrons by subtracting', [
                    ["15 protons, 31 neutrons, 15 electrons", 2, 'the mass number counts protons and neutrons together, so there are 31 − 15 = 16 neutrons.'],
                ]],
                ['Draw or describe an atom of carbon.', 3, "Nucleus with 6 protons and 6 neutrons\nTwo shells: 2 electrons and 4 electrons", 'showed both shells with the right number of electrons', [
                    ["Nucleus with 6 protons and 6 neutrons\nOne shell with 6 electrons", 2, 'the first shell holds only 2 electrons. The other 4 go into the second one.'],
                    ["Nucleus with 6 electrons, protons around it", 0, 'you exchanged them. The protons sit in the nucleus, the electrons in the shells.'],
                ]],
                ['Write the electron arrangement of sulphur (16).', 2, '2, 8, 6', 'filled the shells in order', [
                    ['8, 8', 0, 'the innermost shell takes 2 electrons only: 2, 8, 6.'],
                ]],
                ['What are isotopes?', 2, 'Atoms of the same element with different numbers of neutrons.', 'said clearly what is the same and what differs', [
                    ['Atoms with different numbers of protons.', 0, 'another number of protons means another element. Isotopes differ in the neutrons.'],
                ]],
            ], 'Find out how carbon-14 helps to date very old bones, such as those of Lucy.'],
        ],
        4 => [
            'name' => 'The periodic table',
            'about' => 'A map of the elements, and what the place of an element tells.',
            'lessons' => [
                ['Groups and periods', <<<'T'
                    The periodic table orders the elements by their atomic number.

                    - A column is a **group**. Elements of a group have the same number of valence electrons and therefore react in a similar way.
                    - A row is a **period**. Its number tells how many shells the atom has.

                    > Example: Magnesium is in period 3 and group 2. It has three shells and two valence electrons: 2, 8, 2.

                    # Families worth knowing
                    - Group 1, the **alkali metals**, react violently with water.
                    - Group 17, the **halogens**, lack one electron and are very reactive.
                    - Group 18, the **noble gases**, have full outer shells and hardly react at all.
                    T],
                ['Metals and non-metals', <<<'T'
                    A line like a staircase divides the table. To its left stand the **metals**, to its right the **non-metals**.

                    - Metals shine, conduct heat and electricity and can be hammered into shape. Their atoms **give away** electrons easily.
                    - Non-metals are often gases or brittle solids and conduct badly. Their atoms tend to **take** electrons.
                    - Along the staircase stand **metalloids** such as silicon, which is used in every telephone.

                    # Trends
                    Down a group the atoms grow, because each step adds a shell. Along a period from left to right they get smaller, because more protons pull on the same shells.
                    T],
            ],
            'practice' => ['Periodic table', ['Find the group and the period of potassium.', 'Which has more valence electrons: aluminium or phosphorus?', 'Metal or non-metal: calcium, sulphur, iron, neon?', 'Why do lithium and sodium react in a similar way?', 'Which atom is larger, sodium or chlorine? Explain.']],
            'link' => ['Interactive periodic table', 'https://ptable.com/', 'Click on an element to see its properties.'],
            'homework' => ['Periodic table', 'Use the periodic table in your book.', 10, [
                ['An element has the arrangement 2, 8, 5. Give its group, its period and its name.', 3, 'Group 15, period 3, phosphorus', 'read both numbers from the electron arrangement', [
                    ['Group 5, period 2, nitrogen', 1, 'count the shells: there are three, so it is in period 3. With 2 + 8 + 5 = 15 protons it is phosphorus.'],
                ]],
                ['Why are the noble gases so unreactive?', 3, 'Their outer shell is full, so they need no electrons and give none away.', 'explained it with the full outer shell', [
                    ['Because they are gases.', 0, 'oxygen and chlorine are gases too, and very reactive. The full outer shell is the reason.'],
                ]],
                ['Name two properties of metals.', 2, 'They conduct electricity and can be hammered into shape.', 'chose properties that all metals share', [
                    ['They are hard and grey.', 1, 'copper is not grey and sodium can be cut with a knife. Conducting electricity is a better answer.'],
                ]],
                ['Which atom is larger, lithium or potassium? Why?', 2, 'Potassium, because it has four shells and lithium only two.', 'used the number of shells as the reason', [
                    ['Lithium, because it is lighter.', 0, 'potassium stands below lithium and has two more shells.'],
                ]],
            ], 'Find out who left empty places in his table for elements that nobody had found yet.'],
        ],
        5 => [
            'name' => 'Ions and ionic bonds',
            'about' => 'Atoms that give and take electrons.',
            'lessons' => [
                ['How ions form', <<<'T'
                    Atoms are most stable with a full outer shell. Some reach it by giving or taking electrons.

                    > Sodium (2, 8, 1) gives one electron away. Now it has 11 protons but only 10 electrons: Na⁺.
                    > Chlorine (2, 8, 7) takes one electron. Now it has 17 protons and 18 electrons: Cl⁻.

                    A charged atom is an **ion**. Metals form positive ions, non-metals negative ones.

                    Note the direction: whoever **loses** an electron becomes **positive**, because the electron took a negative charge with it.

                    # Charges by group
                    Group 1 gives +1, group 2 gives +2, group 16 gives −2 and group 17 gives −1.
                    T],
                ['Ionic compounds and their formulas', <<<'T'
                    Opposite charges attract. The attraction between positive and negative ions is the **ionic bond**.

                    In a crystal of salt each ion is surrounded by ions of the other kind. This gives ionic compounds high melting points. Solid salt does not conduct electricity, but melted or dissolved salt does, because then the ions can move.

                    # Writing a formula
                    The charges must add up to zero.

                    > Magnesium is 2+ and chlorine 1−. One Mg²⁺ needs two Cl⁻: MgCl₂.
                    > Aluminium is 3+ and oxygen 2−. Two Al³⁺ (+6) need three O²⁻ (−6): Al₂O₃.
                    T],
            ],
            'practice' => ['Ions', ['Which ion does potassium form? And sulphur?', 'Write the formula of calcium oxide.', 'Write the formula of sodium oxide.', 'How many electrons has Mg²⁺?', 'Why does salt water conduct electricity?']],
            'homework' => ['Ions and ionic bonds', 'Show the charges before you write a formula.', 10, [
                ['Which ion does calcium (2, 8, 8, 2) form? Explain.', 3, 'Ca²⁺, because it gives away its two outer electrons.', 'explained the charge with the electrons that are lost', [
                    ['Ca²⁻, because it loses two electrons.', 1, 'electrons are negative. Whoever loses them becomes positive: Ca²⁺.'],
                ]],
                ['Write the formula of magnesium chloride.', 3, "Mg²⁺ and Cl⁻\nMgCl₂", 'balanced the charges with two chloride ions', [
                    ["Mg²⁺ and Cl⁻\nMgCl", 1, 'the charges must add up to zero. One Mg²⁺ needs two Cl⁻.'],
                    ["Mg₂Cl", 0, 'you put the 2 at the wrong ion. Magnesium is 2+, so two chloride ions are needed.'],
                ]],
                ['Why has salt a high melting point?', 2, 'The ions attract each other strongly from all sides.', 'spoke about the attraction in the whole crystal', [
                    ['Because it is a solid.', 0, 'ice is a solid too and melts at 0 °C. The strong attraction between the ions is the reason.'],
                ]],
                ['Does solid salt conduct electricity? Explain.', 2, 'No, because its ions cannot move.', 'remembered that the ions must be free to move', [
                    ['Yes, because it has charges.', 0, 'the charges are there, but in a solid they are fixed. Dissolve or melt the salt.'],
                ]],
            ], 'Write the formula of the compound of aluminium and sulphur.'],
        ],
        6 => [
            'name' => 'Covalent bonds',
            'about' => 'Atoms that share electrons.',
            'lessons' => [
                ['Sharing electrons', <<<'T'
                    Two non-metals both want electrons. Neither gives any away, so they **share**. A shared pair of electrons is a **covalent bond**.

                    > Hydrogen (1 electron) needs one more. Two hydrogen atoms share a pair: H–H.
                    > Oxygen (2, 6) needs two more. In water it shares one pair with each of two hydrogen atoms: H–O–H.

                    # Double and triple bonds
                    - Oxygen, O₂: two shared pairs, O=O
                    - Nitrogen, N₂: three shared pairs, N≡N
                    - Carbon dioxide, CO₂: O=C=O

                    A group of atoms joined in this way is a **molecule**.
                    T],
                ['Comparing the two kinds of bond', <<<'T'
                    Look at the elements first. A metal and a non-metal usually form an **ionic** compound. Two non-metals form a **covalent** one.

                    # Small molecules
                    - They melt and boil at low temperatures. Water, methane and oxygen are examples.
                    - They do not conduct electricity, because there are no ions.
                    - The bonds **inside** a molecule are strong. Only the forces **between** the molecules are weak, and only these break when water boils.

                    # Giant structures
                    In a diamond every carbon atom is joined to four others. There are no single molecules, and it needs more than 3500 °C to break the bonds.
                    T],
            ],
            'practice' => ['Covalent bonds', ['Ionic or covalent: KBr, NH₃, MgO, CH₄?', 'How many covalent bonds does nitrogen form?', 'Draw a molecule of methane.', 'Why does sugar water not conduct electricity?', 'Which bonds break when water boils?']],
            'homework' => ['Covalent bonds', 'Draw the electrons of the outer shell in question 2.', 10, [
                ['Ionic or covalent: sodium oxide, carbon dioxide, ammonia?', 3, "Sodium oxide: ionic\nCarbon dioxide: covalent\nAmmonia: covalent", 'looked for the metal in each compound', [
                    ["Sodium oxide: covalent\nCarbon dioxide: covalent\nAmmonia: covalent", 2, 'sodium is a metal and gives its electron away, so sodium oxide is ionic.'],
                ]],
                ['Draw or describe the bonds in a molecule of water.', 3, "Oxygen shares one pair of electrons with each hydrogen: H–O–H", 'gave oxygen exactly two bonds', [
                    ["Oxygen gives one electron to each hydrogen.", 0, 'in water nothing is given away. Oxygen and hydrogen share pairs of electrons.'],
                    ["H–H–O", 1, 'hydrogen can form only one bond, so it cannot stand in the middle.'],
                ]],
                ['How many shared pairs are there in a molecule of nitrogen?', 2, 'Three', 'counted what nitrogen needs: three more electrons', [
                    ['Two', 0, 'nitrogen has 5 outer electrons and needs three more, so there are three shared pairs.'],
                ]],
                ['Why does methane boil at a low temperature?', 2, 'The forces between the molecules are weak.', 'spoke about the forces between molecules, not about the bonds inside', [
                    ['The bonds between carbon and hydrogen are weak.', 0, 'these bonds are strong and do not break when methane boils. The forces between the molecules are weak.'],
                ]],
            ], 'Graphite and diamond are both pure carbon. Find out why one writes and the other cuts glass.'],
        ],
        7 => [
            'name' => 'Formulas and equations',
            'about' => 'Writing a reaction so that no atom is lost.',
            'lessons' => [
                ['Balancing equations', <<<'T'
                    In a chemical reaction atoms are only arranged in a new way. None appears and none disappears. Therefore each side of an equation must have the same atoms.

                    > Hydrogen burns: H₂ + O₂ → H₂O
                    > Left: 2 H and 2 O. Right: 2 H and 1 O. Not balanced.
                    > Put 2 in front of water: H₂ + O₂ → 2H₂O. Now there are 4 H on the right.
                    > Put 2 in front of hydrogen: 2H₂ + O₂ → 2H₂O. Balanced.

                    # The most important rule
                    Change only the numbers **in front of** a formula, never the small ones inside. H₂O₂ is not "more water" but a different substance, a bleach.
                    T],
                ['Conservation of mass', <<<'T'
                    If no atom is lost, no mass is lost. The mass of everything at the start equals the mass of everything at the end.

                    > Example: 12 g of carbon burn with 32 g of oxygen. They give 44 g of carbon dioxide.

                    But wood ash weighs much less than the wood! That is no contradiction. The gases have escaped into the air. In a closed vessel the balance would show the same as before.

                    # Kinds of reaction
                    - **Combination**: 2Mg + O₂ → 2MgO
                    - **Decomposition**: CaCO₃ → CaO + CO₂
                    - **Displacement**: Zn + CuSO₄ → ZnSO₄ + Cu
                    T],
            ],
            'practice' => ['Equations', ['Balance: Na + Cl₂ → NaCl', 'Balance: Mg + HCl → MgCl₂ + H₂', 'Balance: CH₄ + O₂ → CO₂ + H₂O', '10 g of limestone give 5.6 g of calcium oxide. How much carbon dioxide escapes?', 'Which kind of reaction is 2H₂O → 2H₂ + O₂?']],
            'link' => ['PhET: balancing equations', 'https://phet.colorado.edu/en/simulations/balancing-chemical-equations', 'A game with three levels. The first two are enough for now.'],
            'homework' => ['Balancing equations', 'Count the atoms on both sides and write the counts under the equation.', 10, [
                ['Balance: Mg + O₂ → MgO', 3, "2Mg + O₂ → 2MgO\n2 Mg and 2 O on each side", 'checked the balance by counting', [
                    ["Mg + O₂ → MgO₂", 0, 'you changed the substance. MgO₂ is not magnesium oxide. Only the numbers in front may change.'],
                    ["Mg + O₂ → 2MgO", 1, 'the oxygen is balanced now, but there are two Mg on the right and one on the left.'],
                ]],
                ['Balance: N₂ + H₂ → NH₃', 3, "N₂ + 3H₂ → 2NH₃\n2 N and 6 H on each side", 'found the common number of hydrogen atoms', [
                    ["N₂ + H₂ → 2NH₃", 1, 'nitrogen is right. Now there are 6 H on the right, so three H₂ are needed on the left.'],
                ]],
                ['24 g of magnesium react with 16 g of oxygen. How much magnesium oxide forms?', 2, '24 + 16 = 40 g', 'used the conservation of mass', [
                    ['24 − 16 = 8 g', 0, 'nothing is lost: the product contains all the magnesium and all the oxygen.'],
                ]],
                ['Why does the ash of a piece of wood weigh less than the wood?', 2, 'Carbon dioxide and steam have escaped into the air.', 'thought of the gases that nobody sees', [
                    ['Fire destroys matter.', 0, 'matter is never destroyed. The missing mass has escaped as gas.'],
                ]],
            ], 'Balance the burning of propane: C₃H₈ + O₂ → CO₂ + H₂O.'],
        ],
        8 => [
            'name' => 'Acids, bases and salts',
            'about' => 'Sour, soapy and neutral, and how to measure it.',
            'lessons' => [
                ['Acids and bases around us', <<<'T'
                    Lemon juice, vinegar and the juice in your stomach are **acids**. Soap, ash in water and toothpaste are **bases**. Never find out by tasting!

                    An **indicator** shows it by its colour. Litmus is red in an acid and blue in a base.

                    # The pH scale
                    - below 7: acid. The smaller the number, the stronger the acid.
                    - 7: neutral, like pure water
                    - above 7: base

                    One step on the scale is a factor of ten. A solution of pH 3 is ten times as acidic as one of pH 4.

                    You can make an indicator yourself: boil some red cabbage or red petals of a rose and use the coloured water.
                    T],
                ['Neutralisation', <<<'T'
                    An acid and a base take away each other's effect. This is called **neutralisation**:

                    acid + base → salt + water

                    > HCl + NaOH → NaCl + H₂O

                    # Where it is useful
                    - Farmers put lime on soil that is too acidic.
                    - A tablet against stomach pain contains a weak base.
                    - Toothpaste neutralises the acid that bacteria make from sugar.

                    Which salt you get depends on both partners. Hydrochloric acid gives chlorides, sulphuric acid gives sulphates and nitric acid gives nitrates.
                    T],
            ],
            'practice' => ['Acids and bases', ['Acid, base or neutral: pH 2, pH 7, pH 9?', 'Which colour has litmus in lemon juice?', 'Complete: HCl + KOH → … + …', 'A farmer measures pH 5 in a field. What can be done?', 'How many times as acidic is pH 2 compared with pH 4?']],
            'homework' => ['Acids and bases', 'Use the pH scale from the lesson.', 10, [
                ['Order from the most acidic to the most basic: soap (pH 10), lemon juice (pH 2), water (pH 7), rain (pH 6).', 3, 'Lemon juice, rain, water, soap', 'read the scale in the right direction', [
                    ['Soap, water, rain, lemon juice', 1, 'you began with the largest number. A small pH means a strong acid.'],
                ]],
                ['Complete: HCl + NaOH → ?', 3, 'NaCl + H₂O', 'named both products, the salt and the water', [
                    ['NaCl', 1, 'the salt is right, but every neutralisation also gives water.'],
                ]],
                ['Why does lime help an acidic soil?', 2, 'Lime is a base and neutralises the acid.', 'gave the reason with the right word, neutralise', [
                    ['Lime feeds the plants.', 0, 'lime is no food here. It is a base and neutralises the acid in the soil.'],
                ]],
                ['Which colour has litmus in soap water?', 2, 'Blue', 'knew the colour of litmus in a base', [
                    ['Red', 0, 'red shows an acid. Soap is a base, so litmus turns blue.'],
                ]],
            ], 'Make an indicator from red petals and test three liquids at home.'],
        ],
        9 => [
            'name' => 'Rates of reaction',
            'about' => 'Why some reactions take a second and others a year.',
            'lessons' => [
                ['What makes a reaction faster', <<<'T'
                    Particles react when they meet with enough energy. Whatever makes such meetings more frequent makes the reaction faster.

                    - **Temperature**: warm particles move faster and hit harder. Food spoils slowly in a cold place.
                    - **Concentration**: more particles in the same space meet more often.
                    - **Surface**: thin pieces of wood catch fire more easily than a log.
                    - **Catalyst**: a substance that speeds a reaction up and is not used up itself. The enzymes in your body are catalysts.

                    Rust needs months and an explosion a thousandth of a second, but the same rules hold for both.
                    T],
            ],
        ],
        10 => [
            'name' => 'Air and water',
            'about' => 'Two substances that we need every day, and how to keep them clean.',
            'lessons' => [
                ['The air we breathe', <<<'T'
                    Dry air consists of about 78 % nitrogen, 21 % oxygen and 1 % other gases, mostly argon. The share of carbon dioxide is only about 0.04 %, but it keeps the Earth warm.

                    # Testing gases
                    - **Oxygen** makes a glowing stick burn again.
                    - **Hydrogen** burns with a small pop.
                    - **Carbon dioxide** turns lime water milky.

                    Cooking on an open fire in a closed room fills the air with smoke and carbon monoxide, a gas that you can neither see nor smell. A chimney or an open window saves lives.
                    T],
            ],
        ],
    ],
    'quizzes' => [
        'first' => ['Quiz 1: matter and changes', [
            ['mc', 'Which of these is a chemical change?', 'Wood burns.', ['Ice melts.', 'Salt dissolves.', 'Glass breaks.'], 'Ash and gases are new substances.'],
            ['mc', 'Which of these is a compound?', 'water', ['air', 'iron', 'soil'], 'Hydrogen and oxygen are joined in a fixed ratio.'],
            ['tf', 'Water should be poured into acid, not acid into water.', false, 'Always pour the acid into the water.'],
            ['sa', 'Which method separates sand from water with paper?', ['filtration', 'filtering', 'filter'], 'evaporation', 'Filtration: the sand stays in the paper.'],
            ['mc', 'Which property does distillation use?', 'boiling point', ['colour', 'size of the particles', 'magnetism'], 'The substance with the lower boiling point evaporates first.'],
        ]],
        'exam' => ['Mid-semester examination', [
            ['num', 'An atom has atomic number 19 and mass number 39. How many neutrons has it?', 20, 39, '39 − 19 = 20.'],
            ['mc', 'Which particles are in the nucleus?', 'protons and neutrons', ['protons and electrons', 'only electrons', 'only neutrons'], 'The electrons move in shells around it.'],
            ['mc', 'What is the electron arrangement of magnesium (12)?', '2, 8, 2', ['2, 10', '8, 4', '2, 2, 8'], 'The shells fill from the inside.'],
            ['tf', 'Isotopes of an element have the same number of protons.', true, 'They differ in the number of neutrons.'],
            ['num', 'In which period is an element with the arrangement 2, 8, 7?', 3, 7, 'Three shells mean period 3.'],
            ['mc', 'Which group hardly reacts at all?', 'the noble gases', ['the alkali metals', 'the halogens', 'group 2'], 'Their outer shell is full.'],
            ['mc', 'What is the formula of calcium chloride?', 'CaCl₂', ['CaCl', 'Ca₂Cl', 'Ca₂Cl₂'], 'One Ca²⁺ needs two Cl⁻.'],
            ['num', 'How many electrons has the ion Na⁺? Sodium has atomic number 11.', 10, 12, 'It has lost one.'],
            ['tf', 'Solid salt conducts electricity.', false, 'Its ions cannot move.'],
            ['sa', 'What do we call a substance that consists of only one kind of atom?', ['element', 'an element', 'elements'], 'compound', 'An element.'],
        ]],
        'second' => ['Quiz 2: bonds and equations', [
            ['mc', 'Which compound has covalent bonds?', 'CH₄', ['NaCl', 'MgO', 'KBr'], 'Carbon and hydrogen are both non-metals.'],
            ['num', 'Balance N₂ + 3H₂ → ?NH₃. Which number stands in front of NH₃?', 2, 3, 'Two N on the left need two NH₃.'],
            ['tf', 'To balance an equation you may change the small numbers inside a formula.', false, 'That would make a different substance.'],
            ['num', '4 g of hydrogen react with 32 g of oxygen. How many grams of water form?', 36, 28, 'Mass is conserved.'],
            ['mc', 'How many pairs of electrons are shared in O₂?', '2', ['1', '3', '4'], 'Oxygen needs two more electrons.'],
        ]],
        'next' => ['Quiz 3: acids and bases', [
            ['mc', 'Which pH belongs to a strong acid?', '1', ['6', '8', '13'], 'The smaller the number, the stronger the acid.'],
            ['tf', 'Litmus is blue in soap water.', true, 'Soap is a base.'],
            ['sa', 'What do we call the reaction of an acid with a base?', ['neutralisation', 'neutralization'], 'combustion', 'Neutralisation gives a salt and water.'],
            ['mc', 'What forms from HCl and KOH?', 'KCl and water', ['K₂Cl and water', 'KCl only', 'KOHCl'], 'Acid + base → salt + water.'],
        ]],
    ],
    'announcements' => [
        ['w1', 'Welcome to Grade 9 Chemistry', "Please read the lesson about safety before our first practical lesson. Nobody works at the bench who has not read it.\n\nA copy of the periodic table hangs in the classroom. Copy the first twenty elements into your exercise book this week.", ''],
        ['w5', 'Mid-semester examination: atoms, table and ions', "The examination is next week and covers weeks 1 to 5. The periodic table will be on the board, so you need not learn it by heart.\n\nPractise three things: counting neutrons, electron arrangements, and formulas of ionic compounds.", ''],
        ['w7', 'Balancing equations: extra lesson', "Many of you asked for more practice with equations. I stay for half an hour after the last lesson this week. Bring the worksheet and a pencil.", ''],
        ['-1', 'Practical lesson: red petals', "For the lesson on indicators we need red petals or red cabbage. If you have some at home, please bring a handful.", ''],
    ],
    'threads' => [
        ['student001', ['s', -2, 17, "In question 1 I wrote MgO₂ first, and then I corrected it. Why is it not allowed to change the small number?"], ['t', -2, 19, "The small number belongs to the name of the substance. MgO₂ is another substance with other properties. The number in front says only how many you have."]],
        ['student013', ['t', -31, 15, "{name}, your drawings of the atoms were the clearest in the class. May I show them to the other sections?"], ['s', -31, 18, "Yes, of course. Thank you!"]],
    ],
];

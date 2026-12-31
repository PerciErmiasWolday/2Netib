<?php
// Grade 9 Physics. Written for 2Netib; how the parts are used is described in ../README.md.
return [
    'code' => 'PHYS9',
    'summary' => 'Measuring, describing and explaining motion, force and energy, with simple experiments that need no laboratory.',
    'objectives' => [
        'Measure with the right instrument and give every result a unit.',
        'Read and draw distance-time and velocity-time graphs.',
        'Calculate speed, velocity and acceleration for motion in a straight line.',
        'Use the three laws of Newton to explain what moves and what stays at rest.',
        'Calculate work, energy and power, and follow energy from one form to another.',
        'Plan a fair experiment and describe its result honestly.',
    ],
    'materials' => 'An exercise book, a ruler of 30 cm and a simple calculator. For the experiments: a stone, some string and a telephone or watch with seconds.',
    'weeks' => [
        1 => [
            'name' => 'Physical quantities and units',
            'about' => 'What can be measured, and in which unit.',
            'lessons' => [
                ['Quantities and SI units', <<<'T'
                    A **physical quantity** is something that can be measured. A result always has two parts, a number and a unit. "The table is 1.2" says nothing; "1.2 m" does.

                    Scientists everywhere use the same **SI units**.

                    - Length: metre (m)
                    - Mass: kilogram (kg)
                    - Time: second (s)
                    - Temperature: kelvin (K)
                    - Electric current: ampere (A)

                    Other units are built from these. Speed is measured in metres per second (m/s), and density in kilograms per cubic metre (kg/m³).

                    # Prefixes
                    kilo means 1000, centi means 1/100 and milli means 1/1000. So 3.5 km = 3500 m and 250 mm = 0.25 m.
                    T],
                ['Converting speeds', <<<'T'
                    Road signs use kilometres per hour, but our formulas need metres per second.

                    One kilometre is 1000 metres and one hour is 3600 seconds. So 1 km/h = 1000 m ÷ 3600 s.

                    > Example: 72 km/h = 72 × 1000 ÷ 3600 = 20 m/s.

                    # A short way
                    - From km/h to m/s: divide by 3.6.
                    - From m/s to km/h: multiply by 3.6.

                    Check whether your answer makes sense. The number in m/s must be the smaller one. If a bus drives at 259 m/s, you multiplied where you should have divided.
                    T],
            ],
            'practice' => ['Units and prefixes', ['Write 4.2 km in metres.', 'Write 350 g in kilograms.', 'Write 2.5 hours in seconds.', 'Convert 54 km/h to m/s.', 'Convert 15 m/s to km/h.', 'A tank is 2 m long, 1 m wide and 50 cm high. Find its volume in m³.']],
            'homework' => ['Units and measurement', 'Convert each quantity. Write the calculation, not only the result.', 10, [
                ['Convert 90 km/h to m/s.', 3, '90 × 1000 ÷ 3600 = 25 m/s', 'showed both parts of the conversion', [
                    ['90 × 3.6 = 324 m/s', 1, 'you multiplied by 3.6 where you had to divide. No bus drives 324 metres in one second.'],
                ]],
                ['Convert 750 g to kg.', 2, '750 ÷ 1000 = 0.75 kg', 'divided by 1000 and kept the unit', [
                    ['750 ÷ 100 = 7.5 kg', 0, 'one kilogram has 1000 grams, not 100.'],
                ]],
                ['A field is 0.4 km long and 150 m wide. Find its area in m².', 3, "0.4 km = 400 m\n400 × 150 = 60 000 m²", 'changed to one unit before multiplying', [
                    ['0.4 × 150 = 60 m²', 1, 'both lengths need the same unit. 0.4 km is 400 m, so the area is 60 000 m².'],
                ]],
                ['Name the SI unit of mass, time and length.', 2, 'kilogram, second, metre', 'knew that the SI unit of mass is the kilogram', [
                    ['gram, second, metre', 1, 'the SI unit of mass is the kilogram, although "gram" looks like the simpler one.'],
                ]],
            ], 'Measure how long your street is by counting steps, and say how sure you are of the result.'],
        ],
        2 => [
            'name' => 'Measuring in practice',
            'about' => 'Instruments, errors, density and planning a fair experiment.',
            'lessons' => [
                ['Errors and how to make them small', <<<'T'
                    No measurement is perfect. If five of you measure the same table, you get five slightly different results.

                    # Two kinds of error
                    - A **random error** is sometimes too large and sometimes too small, for example when you press the stopwatch. Repeat the measurement and take the mean.
                    - A **systematic error** always goes the same way, for example when the ruler is worn at the zero mark. Repeating does not help. Change the instrument or the method.

                    > Example: Ten swings of a pendulum take 14.2 s, 14.0 s and 14.4 s. The mean is 14.2 s, so one swing takes 1.42 s.

                    Timing ten swings instead of one makes the error of your thumb ten times smaller.
                    T],
                ['Density', <<<'T'
                    A kilogram of cotton takes more room than a kilogram of iron. **Density** compares mass with volume.

                    density ρ = mass m ÷ volume V

                    > Example: A stone has a mass of 540 g and a volume of 200 cm³. ρ = 540 ÷ 200 = 2.7 g/cm³.

                    # The volume of a stone
                    1. Fill a measuring cylinder with water and read it, for example 150 cm³.
                    2. Put the stone in and read again, for example 185 cm³.
                    3. The stone has a volume of 185 − 150 = 35 cm³.

                    Water has a density of 1 g/cm³. What is denser sinks in it, and what is less dense floats.
                    T],
            ],
            'practice' => ['Density and errors', ['Find the density of 500 g of wood with a volume of 800 cm³. Does it float?', 'Iron has a density of 7.8 g/cm³. Find the mass of 50 cm³.', 'Give one random and one systematic error when you measure a running track with a tape.', 'Find the mean of 8.1 s, 7.9 s and 8.3 s.', 'Water rises from 60 to 84 cm³ when a key is put in. Find the volume of the key.']],
            'homework' => ['Density', 'Write the formula, put the numbers in, and give the unit.', 10, [
                ['A block has a mass of 600 g and a volume of 240 cm³. Find its density.', 3, 'ρ = m ÷ V = 600 ÷ 240 = 2.5 g/cm³', 'started from the formula and finished with the unit', [
                    ['ρ = 240 ÷ 600 = 0.4 g/cm³', 1, 'density is mass divided by volume. You turned the fraction upside down.'],
                    ['ρ = 600 ÷ 240 = 2.5', 2, 'the unit is missing. It comes from the formula: g divided by cm³.'],
                ]],
                ['Does the block float on water? Explain.', 2, 'No. 2.5 g/cm³ is more than 1 g/cm³, so it sinks.', 'compared the density with that of water', [
                    ['No, because it is heavy.', 1, 'a heavy tree trunk floats. Compare the density with 1 g/cm³.'],
                ]],
                ['Oil has a density of 0.9 g/cm³. Find the mass of 500 cm³.', 3, 'm = ρ × V = 0.9 × 500 = 450 g', 'rearranged the formula correctly', [
                    ['m = 500 ÷ 0.9 = 556 g', 1, 'from ρ = m ÷ V follows m = ρ × V. Oil is lighter than water, so 500 cm³ must be less than 500 g.'],
                ]],
                ['How can you make a random error smaller?', 2, 'Repeat the measurement several times and take the mean.', 'remembered to take the mean', [
                    ['Use a better ruler.', 0, 'a better ruler helps against a systematic error. Against a random one, repeat and take the mean.'],
                ]],
            ], 'Find out how you could measure the density of an egg at home.'],
        ],
        3 => [
            'name' => 'Distance, displacement and speed',
            'about' => 'The first words we need to describe motion.',
            'lessons' => [
                ['Distance and displacement', <<<'T'
                    **Distance** is how far you travelled along the way. **Displacement** is how far, and in which direction, you are from the start.

                    > Example: Meron walks 300 m east to the shop and 300 m back. Her distance is 600 m. Her displacement is 0 m, because she is home again.

                    # Scalars and vectors
                    Distance, time and mass have only a size. They are **scalars**. Displacement, velocity and force also have a direction. They are **vectors**.

                    On a sketch we draw a vector as an arrow. The length shows the size and the tip shows the direction.
                    T],
                ['Speed and velocity', <<<'T'
                    average speed = distance ÷ time

                    > Example: A bus drives 180 km in 3 hours. Its average speed is 60 km/h. It was not that fast at every moment: it also stopped in the villages.

                    **Velocity** is displacement divided by time, so it needs a direction, such as 60 km/h to the north.

                    # Finding distance or time
                    From v = s ÷ t follow s = v × t and t = s ÷ v. Use units that fit together: km with hours, or m with seconds.

                    > Example: At 5 m/s you need t = 200 ÷ 5 = 40 s for 200 m.
                    T],
            ],
            'practice' => ['Speed', ['A runner covers 400 m in 80 s. Find the average speed.', 'How far does a cyclist get in 20 minutes at 15 km/h?', 'How long does light need for 300 000 km, if it travels at 300 000 km/s?', 'You walk 40 m north and 30 m east. Find the distance and the displacement.', 'Say whether each is a scalar or a vector: 5 kg, 3 m/s west, 20 s, 40 N down.']],
            'link' => ['PhET: the moving man', 'https://phet.colorado.edu/en/simulations/moving-man', 'Move a man with the mouse and watch his graphs.'],
            'homework' => ['Speed and displacement', 'Give the formula and the unit in every calculation.', 10, [
                ['A girl walks 60 m east and then 80 m north. Find her distance and her displacement.', 3, "Distance: 60 + 80 = 140 m\nDisplacement: √(60² + 80²) = 100 m to the north-east", 'kept distance and displacement apart', [
                    ["Distance: 140 m\nDisplacement: 140 m", 1, 'the displacement is the straight line from start to end: √(60² + 80²) = 100 m.'],
                ]],
                ['A train covers 270 km in 3 hours. Find its average speed in km/h and in m/s.', 3, "270 ÷ 3 = 90 km/h\n90 ÷ 3.6 = 25 m/s", 'converted the speed without a mistake', [
                    ["270 ÷ 3 = 90 km/h", 2, 'the first part is right. The speed in m/s is missing: divide by 3.6.'],
                    ["270 × 3 = 810 km/h", 0, 'speed is distance divided by time. No train drives at 810 km/h; that should have made you suspicious.'],
                ]],
                ['How long does a cyclist need for 12 km at 18 km/h? Answer in minutes.', 2, 't = 12 ÷ 18 = 2/3 h = 40 minutes', 'changed the fraction of an hour into minutes', [
                    ['t = 12 ÷ 18 = 0.67 minutes', 1, 'km divided by km/h gives hours. Multiply by 60 for minutes.'],
                ]],
                ['Give two examples of vectors.', 2, 'velocity and force', 'chose two quantities that have a direction', [
                    ['speed and mass', 0, 'speed and mass have no direction. Velocity and force do.'],
                ]],
            ], 'Work out the average speed of your way to school, with and without the time you wait.'],
        ],
        4 => [
            'name' => 'Motion graphs',
            'about' => 'Reading a journey from a line.',
            'lessons' => [
                ['Distance-time graphs', <<<'T'
                    A distance-time graph shows where something is at every moment. Time goes along, distance goes up.

                    - A **sloping line** means steady speed. The steeper the line, the faster the motion.
                    - A **level line** means rest. Time goes on but the distance stays the same.
                    - A **curve that gets steeper** means that the speed is growing.
                    - A line that comes **down** means that the way back has begun.

                    The gradient of the line is the speed.

                    > Example: Between 0 and 10 minutes a line rises from 0 to 800 m. The speed is 800 ÷ 10 = 80 m per minute.
                    T],
                ['Velocity-time graphs', <<<'T'
                    A velocity-time graph looks similar but tells a different story. Always read the label of the upright axis first.

                    - A **level line** means steady velocity, **not** rest.
                    - A **rising line** means that the velocity grows.
                    - A line **on the time axis** means rest.

                    # Two results from one graph
                    1. The gradient is the acceleration.
                    2. The area under the line is the distance.

                    > Example: A car keeps 20 m/s for 5 s. The area is a rectangle of 20 × 5, so it covers 100 m.
                    > If it goes evenly from 0 to 20 m/s in 5 s, the area is a triangle: ½ × 20 × 5 = 50 m.
                    T],
            ],
            'practice' => ['Motion graphs', ['Sketch a distance-time graph of a walk to a shop, a wait of five minutes, and the way back.', 'On a distance-time graph a line rises from 0 to 60 m in 12 s. Find the speed.', 'What does a level line mean on each kind of graph?', 'A bus goes evenly from 0 to 15 m/s in 10 s. Find the distance from the area.', 'Two lines on a distance-time graph cross. What happens at that moment?']],
            'homework' => ['Motion graphs', 'The graph for questions 1 to 3: from 0 to 4 min the distance grows from 0 to 400 m; from 4 to 7 min it stays at 400 m; from 7 to 9 min it falls to 0.', 10, [
                ['Describe the journey in words.', 3, 'Somebody walks 400 m away in 4 minutes, waits there for 3 minutes, and comes back in 2 minutes.', 'told the whole story, including the wait', [
                    ['Somebody walks up a hill, walks on the top and comes down.', 0, 'the graph is not a picture of the ground. It shows distance against time: the level part means waiting.'],
                    ['Somebody walks away, walks steadily for 3 minutes and comes back.', 2, 'the level part means rest: time goes on, the distance does not change.'],
                ]],
                ['Find the speed in the first part in m/min.', 2, '400 ÷ 4 = 100 m/min', 'used the gradient of the first part', [
                    ['400 ÷ 9 = 44 m/min', 1, 'only the first part was asked for. It lasts 4 minutes.'],
                ]],
                ['In which part is the movement fastest? How do you see that?', 2, 'On the way back: the line is steepest there, 400 m in 2 minutes.', 'compared how steep the parts are', [
                    ['In the first part, because it goes up.', 0, 'up or down shows only the direction. The steepest line is the way back: 200 m/min.'],
                ]],
                ['A velocity-time graph shows a level line at 12 m/s for 5 s. What is the motion, and how far does it go?', 3, 'Steady velocity of 12 m/s. Distance = area = 12 × 5 = 60 m', 'read the label of the axis before the line', [
                    ['It is at rest, so the distance is 0.', 0, 'you read it like a distance-time graph. Here a level line means steady velocity; the area gives 60 m.'],
                    ['Steady velocity of 12 m/s.', 2, 'the distance is missing. It is the area under the line, 12 × 5.'],
                ]],
            ], 'Draw the distance-time graph of a ball that you throw straight up and catch again.'],
        ],
        5 => [
            'name' => 'Acceleration',
            'about' => 'How quickly velocity changes, and how things fall.',
            'lessons' => [
                ['What acceleration means', <<<'T'
                    **Acceleration** tells how much the velocity changes in each second.

                    a = (v − u) ÷ t, with u the velocity at the start and v the velocity at the end

                    > Example: A motorcycle goes from 5 m/s to 17 m/s in 4 s. a = (17 − 5) ÷ 4 = 3 m/s².
                    > Every second it gets 3 m/s faster.

                    # Braking
                    When something slows down, v is smaller than u and the acceleration is negative. From 20 m/s to rest in 5 s, a = (0 − 20) ÷ 5 = −4 m/s².

                    A car at a steady 100 km/h is fast but has **no** acceleration. Fast and accelerating are two different things.
                    T],
                ['Free fall', <<<'T'
                    A stone and a sheet of paper do not reach the ground together. Crumple the paper, and they nearly do. The difference came from the air.

                    Without air everything falls with the same acceleration, g ≈ 10 m/s². This is called **free fall**.

                    - After 1 s the velocity is 10 m/s.
                    - After 2 s it is 20 m/s.
                    - After 3 s it is 30 m/s.

                    The distance grows faster still: s = ½ g t². After 1 s it is 5 m, after 2 s 20 m, and after 3 s 45 m.

                    # Measure a height
                    Drop a stone from a bridge and count the time. If it needs 2 s, the bridge is about 20 m high.
                    T],
            ],
            'practice' => ['Acceleration', ['A car goes from 0 to 24 m/s in 8 s. Find its acceleration.', 'A train brakes from 30 m/s to 10 m/s in 10 s. Find its acceleration.', 'A runner accelerates at 2 m/s² for 3 s from rest. Find the velocity.', 'How fast is a stone after falling for 4 s?', 'How far does it fall in 4 s?']],
            'homework' => ['Acceleration and free fall', 'Use g = 10 m/s².', 10, [
                ['A bus goes from 4 m/s to 16 m/s in 6 s. Find its acceleration.', 3, 'a = (16 − 4) ÷ 6 = 2 m/s²', 'took the change of velocity, not the final velocity', [
                    ['a = 16 ÷ 6 = 2.7 m/s²', 1, 'the bus was already moving at 4 m/s. Acceleration needs the change: 16 − 4 = 12 m/s.'],
                    ['a = (16 − 4) ÷ 6 = 2 m/s', 2, 'the unit of acceleration is m/s²: metres per second, in every second.'],
                ]],
                ['A car brakes from 25 m/s to rest in 5 s. Find its acceleration.', 2, 'a = (0 − 25) ÷ 5 = −5 m/s²', 'gave the negative sign its meaning', [
                    ['a = 25 ÷ 5 = 5 m/s²', 1, 'the car gets slower, so the acceleration is negative.'],
                ]],
                ['A stone falls for 3 s. How fast is it, and how far has it fallen?', 3, "v = 10 × 3 = 30 m/s\ns = ½ × 10 × 9 = 45 m", 'squared the time in the formula for the distance', [
                    ["v = 30 m/s\ns = 30 × 3 = 90 m", 2, 'the stone did not fall at 30 m/s all the time; it started from rest. Use s = ½ g t².'],
                ]],
                ['Can something be fast and have no acceleration? Give an example.', 2, 'Yes, a plane that flies at a steady velocity.', 'separated velocity from acceleration', [
                    ['No, if it is fast it must accelerate.', 0, 'it had to accelerate before, but at steady velocity the acceleration is zero.'],
                ]],
            ], 'Estimate the depth of a well from the time a small stone needs to reach the water.'],
        ],
        6 => [
            'name' => 'Forces and the laws of Newton',
            'about' => 'Why things start, stop and stay as they are.',
            'lessons' => [
                ['The three laws', <<<'T'
                    A **force** is a push or a pull. It is measured in newtons (N).

                    1. **First law.** Without a resulting force, a thing at rest stays at rest, and a moving thing keeps its velocity.
                    2. **Second law.** A resulting force gives acceleration: F = m × a.
                    3. **Third law.** If A pushes B, then B pushes A with the same force in the opposite direction.

                    > Example: A resulting force of 60 N acts on a cart of 20 kg. a = 60 ÷ 20 = 3 m/s².

                    When a bus stops suddenly, you fall forward. Nothing pushed you: your body kept its velocity while the bus lost its own. That is the first law, and the reason for seat belts.
                    T],
                ['Weight and friction', <<<'T'
                    **Mass** tells how much matter there is, in kilograms. **Weight** is the force with which the Earth pulls it, in newtons.

                    W = m × g

                    > Example: A bag of 8 kg has a weight of 8 × 10 = 80 N. On the Moon its mass is still 8 kg, but its weight is only about 13 N.

                    # Friction
                    Friction acts against motion. It wears out shoes and tyres, and yet without it we could neither walk nor brake.

                    If you push a box with 50 N and it moves at steady velocity, friction must be 50 N too. The forces balance, so there is no acceleration.
                    T],
            ],
            'practice' => ['Forces', ['Find the force that gives 5 kg an acceleration of 4 m/s².', 'Find the weight of a student of 52 kg.', 'A box of 10 kg is pushed with 70 N against a friction of 30 N. Find its acceleration.', 'Name the reaction force when you push against a wall.', 'Why is it dangerous to brake on a wet road?']],
            'link' => ['PhET: forces and motion', 'https://phet.colorado.edu/en/simulations/forces-and-motion-basics', 'Push different things and see the resulting force.'],
            'homework' => ['Forces', 'Use g = 10 N/kg. A sketch with arrows helps in question 3.', 10, [
                ['Find the weight of a sack of 25 kg.', 2, 'W = 25 × 10 = 250 N', 'kept mass and weight apart and used newtons', [
                    ['The weight is 25 kg.', 0, '25 kg is the mass. Weight is a force: 25 × 10 = 250 N.'],
                ]],
                ['A resulting force of 45 N acts on 15 kg. Find the acceleration.', 2, 'a = 45 ÷ 15 = 3 m/s²', 'rearranged F = ma correctly', [
                    ['a = 45 × 15 = 675 m/s²', 0, 'from F = m × a follows a = F ÷ m. 675 m/s² would be more than a rocket reaches.'],
                ]],
                ['A box of 20 kg is pulled with 100 N. Friction is 40 N. Find the acceleration.', 3, "Resulting force: 100 − 40 = 60 N\na = 60 ÷ 20 = 3 m/s²", 'found the resulting force before using the second law', [
                    ["a = 100 ÷ 20 = 5 m/s²", 1, 'friction acts against the pull. The resulting force is only 60 N.'],
                ]],
                ['Why do passengers move forward when a bus brakes?', 3, 'Their bodies keep the old velocity while the bus slows down. This is the first law of Newton.', 'explained it with the first law and not with a mysterious push', [
                    ['A force pushes them forward.', 1, 'nothing pushes them. They keep moving because no force has stopped them yet.'],
                ]],
            ], 'A horse pulls a cart, and the cart pulls the horse back with the same force. Why do they move all the same?'],
        ],
        7 => [
            'name' => 'Work, energy and power',
            'about' => 'What it costs to move something, and where the energy goes.',
            'lessons' => [
                ['Work and energy', <<<'T'
                    In physics, **work** is done when a force moves something in its own direction.

                    W = F × s, measured in joules (J)

                    > Example: You push a cart with 40 N for 10 m. The work is 400 J. If you push a wall for an hour, you get tired but you do no work on the wall.

                    **Energy** is the ability to do work. Two forms matter most here:

                    - Potential energy, because of height: Ep = m × g × h
                    - Kinetic energy, because of motion: Ek = ½ × m × v²

                    > Example: A bag of 5 kg on a shelf at 2 m has Ep = 5 × 10 × 2 = 100 J.

                    In the kinetic energy the velocity is squared. Twice the velocity means **four** times the energy.
                    T],
                ['Conservation of energy and power', <<<'T'
                    Energy is never lost. It only changes its form.

                    A stone falls from 5 m. At the top it has only potential energy, just above the ground only kinetic energy. In between it has some of both, and the sum stays the same. Friction turns a part into heat; that part is hard to use again, but it has not disappeared.

                    # Power
                    **Power** tells how quickly work is done: P = W ÷ t, measured in watts (W).

                    > Example: Two girls each carry 200 N up 6 m. Each does 1200 J of work. One needs 10 s, the other 20 s. Their power is 120 W and 60 W.
                    T],
            ],
            'practice' => ['Work, energy and power', ['Find the work of a force of 30 N over 15 m.', 'Find the potential energy of 2 kg at a height of 12 m.', 'Find the kinetic energy of 4 kg at 5 m/s.', 'A pump does 6000 J of work in 2 minutes. Find its power.', 'A stone of 1 kg falls from 20 m. How fast is it just above the ground?']],
            'link' => ['PhET: energy skate park', 'https://phet.colorado.edu/en/simulations/energy-skate-park-basics', 'See potential and kinetic energy change into each other.'],
            'homework' => ['Work and energy', 'Use g = 10 N/kg. Write the formula before the numbers.', 10, [
                ['A crane lifts 200 kg to a height of 9 m. Find the work.', 3, "F = 200 × 10 = 2000 N\nW = 2000 × 9 = 18 000 J", 'turned the mass into a force before calculating the work', [
                    ["W = 200 × 9 = 1800 J", 1, 'work needs a force. The weight of 200 kg is 2000 N.'],
                ]],
                ['Find the kinetic energy of a ball of 0.5 kg at 8 m/s.', 3, 'Ek = ½ × 0.5 × 8² = 16 J', 'squared only the velocity', [
                    ['Ek = ½ × 0.5 × 8 = 2 J', 1, 'the velocity must be squared: 8² = 64.'],
                    ['Ek = (½ × 0.5 × 8)² = 4 J', 1, 'only the velocity is squared, not the whole product.'],
                ]],
                ['The crane needs 30 s. Find its power.', 2, 'P = 18 000 ÷ 30 = 600 W', 'divided the work by the time and gave watts', [
                    ['P = 18 000 × 30 = 540 000 W', 0, 'power is work divided by time, not multiplied.'],
                ]],
                ['Where does the energy of a braking car go?', 2, 'Friction turns the kinetic energy into heat in the brakes and the road.', 'followed the energy instead of letting it disappear', [
                    ['It is used up.', 0, 'energy is never used up. It becomes heat in the brakes and the tyres.'],
                ]],
            ], 'Climb a staircase, measure the time and the height, and work out your own power.'],
        ],
        8 => [
            'name' => 'Simple machines',
            'about' => 'Levers, pulleys and slopes: less force, longer way.',
            'lessons' => [
                ['Levers', <<<'T'
                    A lever is a bar that turns about a fixed point, the **pivot**. It lets a small force move a heavy load.

                    The turning effect of a force is its **moment**: moment = force × distance from the pivot. A lever balances when the moments on both sides are equal.

                    > Example: A stone of 600 N lies 0.2 m from the pivot. You press 1.2 m from the pivot. F × 1.2 = 600 × 0.2, so F = 100 N.

                    Look around you: scissors, a wheelbarrow, a door handle and a bottle opener are all levers.
                    T],
                ['Pulleys, slopes and efficiency', <<<'T'
                    A single fixed pulley changes only the direction of the force. With one fixed and one movable pulley you need half the force, but you must pull twice as much rope.

                    On a slope it is the same: the longer the way, the smaller the force. **No machine saves work.** What you gain in force you lose in distance.

                    # Efficiency
                    A real machine needs a little more work because of friction.

                    efficiency = useful work ÷ work put in × 100 %

                    > Example: You put in 500 J and the load gains 400 J. The efficiency is 80 %. The other 100 J became heat.
                    T],
            ],
            'practice' => ['Simple machines', ['A load of 300 N is 0.5 m from the pivot. Which force balances it at 1.5 m?', 'Name the pivot, the load and the effort of a wheelbarrow.', 'A machine takes in 800 J and gives 600 J. Find its efficiency.', 'Why is a mountain road built in bends?', 'A child of 250 N sits 2 m from the middle of a seesaw. Where must a child of 400 N sit?']],
            'homework' => ['Levers and pulleys', 'Draw the lever in question 1 and mark the pivot.', 10, [
                ['A load of 800 N is 0.3 m from the pivot. Which force balances it at a distance of 1.2 m?', 3, "F × 1.2 = 800 × 0.3 = 240\nF = 200 N", 'set the two moments equal', [
                    ["800 × 1.2 ÷ 0.3 = 3200 N", 1, 'the force must be smaller than the load, because it acts further from the pivot.'],
                ]],
                ['A machine takes in 900 J and gives 720 J of useful work. Find its efficiency.', 3, '720 ÷ 900 × 100 % = 80 %', 'divided the useful work by the work put in', [
                    ['900 ÷ 720 = 125 %', 1, 'no machine gives more than it takes in. Useful work goes on top.'],
                ]],
                ['Does a pulley save work? Explain.', 2, 'No. The force is smaller, but the rope must be pulled further.', 'saw the price that is paid for the smaller force', [
                    ['Yes, because it is easier.', 0, 'it saves force, not work. You pull more rope.'],
                ]],
                ['Name two levers that you use at home.', 2, 'scissors and a bottle opener', 'found good examples', [
                    ['a knife and a rope', 0, 'a lever turns about a fixed point. Scissors or a door handle do that.'],
                ]],
            ], 'Look at a bicycle: which simple machines can you find on it?'],
        ],
        9 => [
            'name' => 'Pressure',
            'about' => 'The same force on a large and on a small area.',
            'lessons' => [
                ['Pressure in solids and liquids', <<<'T'
                    Why does a sharp knife cut better than a blunt one? The force is the same, but it acts on a smaller area.

                    pressure p = force F ÷ area A, measured in pascals (Pa), where 1 Pa = 1 N/m²

                    > Example: A box of 300 N stands on 0.5 m². The pressure is 600 Pa.

                    # Liquids
                    In a liquid the pressure grows with depth: p = ρ × g × h. That is why a dam is thicker at the bottom than at the top.

                    > Example: At a depth of 3 m in water, p = 1000 × 10 × 3 = 30 000 Pa.
                    T],
            ],
        ],
        10 => [
            'name' => 'Heat and temperature',
            'about' => 'Two words that everyday language mixes up.',
            'lessons' => [
                ['Heat is not temperature', <<<'T'
                    **Temperature** tells how hot something is. **Heat** is energy that moves from a hotter to a colder body.

                    A burning match has a much higher temperature than a bath of warm water. But the bath holds far more energy, because there is so much more of it.

                    # How heat travels
                    - **Conduction**: through a material, as along a metal spoon.
                    - **Convection**: with a moving liquid or gas, as in a pot of water.
                    - **Radiation**: without any material, as from the Sun to us.

                    A clay jar keeps water cool because some of the water passes through the wall and evaporates. Evaporation takes heat away.
                    T],
            ],
        ],
    ],
    'quizzes' => [
        'first' => ['Quiz 1: units and density', [
            ['num', 'Convert 108 km/h to m/s.', 30, 389, 'Divide by 3.6.'],
            ['mc', 'Which is the SI unit of mass?', 'kilogram', ['gram', 'newton', 'tonne'], 'The newton is the unit of force.'],
            ['num', 'A stone has a mass of 90 g and a volume of 30 cm³. What is its density in g/cm³?', 3, 0.33, '90 ÷ 30 = 3.'],
            ['tf', 'Repeating a measurement removes a systematic error.', false, 'It always goes the same way, so the mean has it too.'],
            ['mc', 'Which of these is a vector?', 'displacement', ['distance', 'mass', 'time'], 'It has a size and a direction.'],
        ]],
        'exam' => ['Mid-semester examination', [
            ['num', 'Write 2.4 km in metres.', 2400, 240, '1 km = 1000 m.'],
            ['num', 'A car covers 150 m in 6 s. What is its average speed in m/s?', 25, 900, '150 ÷ 6.'],
            ['mc', 'A level line on a distance-time graph means', 'rest', ['steady speed', 'acceleration', 'the way back'], 'Time goes on, the distance does not change.'],
            ['mc', 'A level line on a velocity-time graph above the time axis means', 'steady velocity', ['rest', 'acceleration', 'braking'], 'The velocity stays the same.'],
            ['num', 'A cyclist goes from 3 m/s to 9 m/s in 3 s. What is the acceleration in m/s²?', 2, 3, '(9 − 3) ÷ 3.'],
            ['num', 'How far does a stone fall in 2 s? Use g = 10 m/s² and answer in metres.', 20, 40, '½ × 10 × 2².'],
            ['tf', 'Something that comes back to its starting point has a displacement of zero.', true, 'Displacement is measured from start to end.'],
            ['mc', 'Wood with a density of 0.7 g/cm³ is put into water. What happens?', 'It floats.', ['It sinks.', 'It stays in the middle.', 'It dissolves.'], '0.7 is less than 1 g/cm³.'],
            ['num', 'What distance is under a velocity-time line that rises evenly from 0 to 12 m/s in 5 s? Answer in metres.', 30, 60, 'The area is a triangle: ½ × 12 × 5.'],
            ['sa', 'What do we call a quantity that has a size and a direction?', ['vector', 'a vector', 'vectors'], 'scalar', 'A vector. A scalar has only a size.'],
        ]],
        'second' => ['Quiz 2: forces and energy', [
            ['num', 'What is the weight of 7 kg in newtons? Use g = 10 N/kg.', 70, 7, 'W = m × g.'],
            ['num', 'A force of 24 N acts on 8 kg. What is the acceleration in m/s²?', 3, 192, 'a = F ÷ m.'],
            ['mc', 'You push a wall and it does not move. How much work do you do on it?', 'none', ['a lot', 'as much as your weight', 'it depends on the time'], 'Without a movement there is no work.'],
            ['mc', 'The velocity of a car doubles. Its kinetic energy becomes', 'four times as large', ['twice as large', 'half as large', 'eight times as large'], 'The velocity is squared.'],
            ['tf', 'Action and reaction act on two different bodies.', true, 'You push the wall, and the wall pushes you.'],
        ]],
        'next' => ['Quiz 3: machines and power', [
            ['num', '1200 J of work are done in 60 s. What is the power in watts?', 20, 72000, 'P = W ÷ t.'],
            ['num', 'A load of 100 N is 0.6 m from the pivot. Which force in newtons balances it at 1.2 m?', 50, 200, '100 × 0.6 = F × 1.2.'],
            ['tf', 'A pulley can save work.', false, 'It saves force, but the way gets longer.'],
            ['mc', 'A machine with an efficiency of 75 % takes in 400 J. How much useful work does it do?', '300 J', ['475 J', '100 J', '533 J'], '400 × 0.75.'],
        ]],
    ],
    'announcements' => [
        ['w1', 'Welcome to Grade 9 Physics', "Physics begins with looking closely. Bring a ruler, a calculator and your curiosity.\n\nWe will do small experiments nearly every week. Most of them need only things that you find at home.", ''],
        ['w5', 'What the mid-semester examination covers', "The examination is next week and covers weeks 1 to 5: units, density, speed, graphs and acceleration.\n\nBring a calculator. Write a unit with every result; a number alone earns only half the marks. The two kinds of motion graphs are the part to practise most.", ''],
        ['w7', 'The skate park experiment', "Look at the simulation about the skate park before our next lesson, and find out where the skater is fastest. If you have no connection at home, ask me: we can use the computer in the library.", ''],
        ['0', 'Bring a piece of string and a small stone', "In the next lesson we build a lever and a pulley. Please bring a piece of string of about two metres and a stone that fits into your hand.", ''],
    ],
    'threads' => [
        ['student001', ['t', -1, 16, "{name}, I have not received your homework on work and energy. The lesson on it is still open, and I accept late work until the end of this week."], ['s', -1, 19, "I am sorry, I did not finish question 2. I will submit it tomorrow."]],
        ['student009', ['s', -4, 18, "Is the acceleration of a falling stone different for a heavy one?"], ['t', -4, 20, "A very good question. Without air it is the same for both. The heavy stone is pulled harder, but it also needs more force to get moving. We will drop two stones from the balcony and see."]],
        ['student060', ['s', -9, 17, "I do not understand why the level line means two different things."], ['t', -9, 19, "Look at the label of the upright axis before you look at the line. If it says distance, level means that the distance does not change: rest. If it says velocity, level means that the velocity does not change."]],
    ],
];

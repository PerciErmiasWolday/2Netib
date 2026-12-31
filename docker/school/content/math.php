<?php
// Grade 9 Mathematics. Written for 2Netib; how the parts are used is described in ../README.md.
return [
    'code' => 'MATH9',
    'summary' => 'Numbers, equations, functions and graphs. The course builds the algebra that later work in science and mathematics needs.',
    'objectives' => [
        'Tell rational from irrational numbers and calculate with both.',
        'Solve linear equations, inequalities and systems of two equations, and check the solution.',
        'Describe a function with a rule, a table and a graph.',
        'Find gradients, distances and midpoints on the coordinate plane.',
        'Solve quadratic equations by factorising and with the formula.',
        'Set work out so that somebody else can follow every step.',
    ],
    'materials' => 'A squared exercise book, a ruler, a pencil and a simple calculator. A calculator is not allowed in Quiz 1.',
    'weeks' => [
        1 => [
            'name' => 'Number systems',
            'about' => 'Which kinds of numbers there are, and how to place any of them on the number line.',
            'lessons' => [
                ['Rational and irrational numbers', <<<'T'
                    We count with the **natural numbers** 1, 2, 3 and so on. The **integers** add zero and the negative numbers.

                    A number is **rational** if it can be written as a fraction of two integers with a denominator that is not zero. So 0.75 is rational, because it equals 3/4. The number 0.333… is rational too: it equals 1/3.

                    A decimal that neither stops nor repeats is **irrational**. √2 and π are the best known examples.

                    # How to decide
                    1. Is it a fraction, a whole number or a decimal that stops? Then it is rational.
                    2. Is it a decimal with a block that repeats for ever? Then it is rational.
                    3. Is it the square root of a number that is not a perfect square? Then it is irrational.

                    > Example: √49 is rational, because √49 = 7. √50 is irrational, because 50 is not a perfect square.
                    T],
                ['Simplifying square roots', <<<'T'
                    A square root can often be written more simply. Look for the largest perfect square that divides the number.

                    > Example: √50 = √(25 × 2) = √25 × √2 = 5√2.

                    Roots can be added only when the number under the root is the same, just as 3 metres and 2 litres cannot be added.

                    - 3√2 + 4√2 = 7√2
                    - √8 + √2 = 2√2 + √2 = 3√2
                    - √2 + √3 cannot be written more simply. It is **not** √5.

                    Check the last line with a calculator: √2 + √3 is about 3.15, while √5 is about 2.24.
                    T],
            ],
            'practice' => ['Number systems', ['Write 0.45 as a fraction in its simplest form.', 'Sort into rational and irrational: √16, √20, 2/7, π, 0.1212…', 'Simplify √72.', 'Simplify 2√3 + 5√3 − √3.', 'Between which two whole numbers does √30 lie?']],
            'link' => ['Khan Academy: algebra', 'https://www.khanacademy.org/math/algebra', 'Short videos and extra exercises for the whole semester. Useful if you missed a lesson.'],
            'homework' => ['Rational and irrational numbers', 'Answer all four questions. Show how you decided; an answer alone earns one mark.', 20, [
                ['Is √81 rational or irrational? Explain.', 5, '√81 = 9 and 9 = 9/1, so it is rational.', 'worked out the root before deciding', [
                    ['√81 is irrational because it has a square root sign.', 1, 'the root sign alone does not decide. Work the root out first: √81 = 9, which is a whole number.'],
                ]],
                ['Write 0.36 as a fraction in its simplest form.', 5, '0.36 = 36/100 = 9/25', 'simplified the fraction completely', [
                    ['0.36 = 36/100', 3, 'the fraction is right but not finished. Divide the top and the bottom by 4.'],
                    ['0.36 = 36/10 = 18/5', 1, 'the second decimal place means hundredths, so the denominator is 100. Check: 18/5 is 3.6.'],
                ]],
                ['Simplify √48.', 5, "√48 = √(16 × 3)\n= 4√3", 'found the largest square factor at once', [
                    ["√48 = √(4 × 12)\n= 2√12", 3, 'your step is correct, but 12 still contains the square 4. Look for the largest square factor, 16.'],
                    ["√48 = 24", 0, 'you halved the number. A square root asks which number times itself gives 48.'],
                ]],
                ['Simplify √8 + √18.', 5, "√8 = 2√2\n√18 = 3√2\nTotal = 5√2", 'simplified both roots before adding', [
                    ["√8 + √18 = √26", 1, 'roots cannot be added under one sign. Simplify each one first; then you will see that both contain √2.'],
                ]],
            ], 'Try to show that 0.999… is equal to 1. Bring your idea to the next lesson.'],
        ],
        2 => [
            'name' => 'Linear equations',
            'about' => 'Solving equations with one unknown, with brackets and with the unknown on both sides.',
            'lessons' => [
                ['Equations with one unknown', <<<'T'
                    An equation says that two things are equal. Think of a balance: whatever you do to one side, do to the other.

                    > Example: Solve 3x + 5 = 20.
                    > Take 5 from both sides: 3x = 15.
                    > Divide both sides by 3: x = 5.
                    > Check: 3 × 5 + 5 = 20. It is right.

                    # The unknown on both sides
                    Collect the unknown on one side first. In 5x − 4 = 2x + 11, take 2x from both sides. Then 3x − 4 = 11, so 3x = 15 and x = 5.

                    Always write the check. It takes ten seconds and finds most mistakes.
                    T],
                ['Brackets and word problems', <<<'T'
                    Open brackets first. The number in front multiplies **every** term inside: 3(x + 2) is 3x + 6, not 3x + 2.

                    # From words to an equation
                    1. Decide what the unknown stands for, and write it down.
                    2. Write each sentence as a small expression.
                    3. Join them with an equals sign, and solve.
                    4. Answer the question in words.

                    > Example: Sara is 4 years older than Dawit. Together they are 30. Let Dawit be x years old. Then x + (x + 4) = 30, so 2x = 26 and x = 13. Dawit is 13 and Sara is 17.
                    T],
            ],
            'practice' => ['Linear equations', ['Solve x + 9 = 21.', 'Solve 2x − 5 = 11.', 'Solve 3(x + 2) = 18.', 'Solve 5x + 1 = 3x + 9.', 'A rectangle is 3 cm longer than it is wide. Its perimeter is 26 cm. Find its width.', 'Solve (x − 1)/4 = 3.']],
            'homework' => ['Linear equations', 'Solve each equation and check your answer by putting it back. Photograph your exercise book or type the steps.', 20, [
                ['Solve 7y − 4 = 31.', 5, "7y = 31 + 4 = 35\ny = 5\nCheck: 7 × 5 − 4 = 31", 'kept the equation balanced and wrote the check', [
                    ["7y = 31 − 4 = 27\ny = 27/7", 2, 'to remove −4 you add 4 to both sides. You took it away a second time.'],
                ]],
                ['Solve 5m = 2m + 21.', 5, "5m − 2m = 21\n3m = 21\nm = 7", 'collected the unknown on one side first', [
                    ["7m = 21\nm = 3", 2, 'when 2m moves to the left it must be subtracted: 5m − 2m = 3m, not 7m.'],
                ]],
                ['Solve 2(a + 3) = 18.', 5, "2a + 6 = 18\n2a = 12\na = 6", 'multiplied every term in the bracket', [
                    ["2a + 3 = 18\n2a = 15\na = 7.5", 2, 'the 2 multiplies both terms in the bracket, so 2(a + 3) = 2a + 6.'],
                ]],
                ['Three pens and a notebook of 25 birr cost 70 birr. What does one pen cost?', 5, "Let p be the price of a pen.\n3p + 25 = 70\n3p = 45\np = 15 birr", 'said what the letter stands for before writing the equation', [
                    ["70 ÷ 3 = 23.3 birr", 1, 'take the price of the notebook away before you divide by three. An equation helps: 3p + 25 = 70.'],
                    ["3p + 25 = 70\np = 15", 4, 'the equation and the solution are right. Say what p stands for and answer in birr.'],
                ]],
            ], 'Write a word problem of your own whose answer is 12 and swap it with a classmate.'],
        ],
        3 => [
            'name' => 'Inequalities',
            'about' => 'Statements with <, >, ≤ and ≥, and how to draw their solutions.',
            'lessons' => [
                ['Solving inequalities', <<<'T'
                    An equation usually has one solution. An **inequality** such as x + 3 > 7 has many: every number greater than 4.

                    You may add, subtract, multiply and divide as in an equation, with **one exception**. When you multiply or divide both sides by a negative number, the sign turns round.

                    # Why the sign turns round
                    2 is less than 5. Multiply both by −1: now −2 is **greater** than −5. The order has changed.

                    > Example: Solve −2x < 8. Divide both sides by −2 and turn the sign: x > −4.
                    > Check with x = 0: −2 × 0 = 0, and 0 < 8 is true. Zero is greater than −4, as it should be.
                    T],
                ['Solutions on the number line', <<<'T'
                    A solution of an inequality is a part of the number line.

                    - An **open circle** means that the end is not included (< or >).
                    - A **filled circle** means that the end is included (≤ or ≥).
                    - The arrow shows on which side the solutions lie.

                    > Example: For x ≥ −1 draw a filled circle at −1 and an arrow to the right.

                    # Two conditions at once
                    −2 < x ≤ 3 means that x is greater than −2 **and** at most 3. Draw an open circle at −2, a filled one at 3, and join them. The whole numbers in it are −1, 0, 1, 2 and 3.
                    T],
            ],
            'practice' => ['Inequalities', ['Solve x − 6 < 2.', 'Solve 4x ≥ 20 and draw the solution.', 'Solve −3x > 12.', 'Solve 2x + 1 ≤ 9.', 'List the whole numbers for which −3 ≤ x < 2.']],
            'homework' => ['Solving inequalities', 'Solve each inequality. Draw the solution of question 2 on a number line, or describe the drawing in words.', 20, [
                ['Solve x + 8 > 3.', 5, "x > 3 − 8\nx > −5", 'isolated x correctly, also with a negative result', [
                    ["x > 11", 2, 'subtract 8 from both sides. You added it on the right.'],
                ]],
                ['Solve 3x − 2 ≤ 10 and draw the solution.', 5, "3x ≤ 12\nx ≤ 4\nFilled circle at 4, arrow to the left.", 'used a filled circle because 4 is included', [
                    ["3x ≤ 12\nx ≤ 4\nOpen circle at 4, arrow to the left.", 4, 'the sign ≤ includes 4, so the circle must be filled.'],
                    ["3x ≤ 8\nx ≤ 8/3", 2, 'add 2 to both sides before you divide by 3.'],
                ]],
                ['Solve −4x < 12.', 5, "Divide by −4 and turn the sign:\nx > −3", 'turned the sign when dividing by a negative number', [
                    ["x < −3", 2, 'you divided both sides by a negative number without reversing the inequality. Test x = 0: it satisfies −4x < 12, but it is not less than −3.'],
                ]],
                ['Solve 5 − 2x ≥ 1.', 5, "−2x ≥ −4\nx ≤ 2", 'kept control of two negative signs', [
                    ["−2x ≥ −4\nx ≥ 2", 3, 'the first step is right. Dividing by −2 turns ≥ into ≤.'],
                    ["3x ≥ 1\nx ≥ 1/3", 0, '5 − 2x cannot become 3x. The 5 is a number and −2x is a term with x; they stay apart.'],
                ]],
            ], 'Think about this one: for which x is x² < x? Try some fractions.'],
        ],
        4 => [
            'name' => 'Functions',
            'about' => 'A rule that gives exactly one output for each input, as a table, a formula and a graph.',
            'lessons' => [
                ['What a function is', <<<'T'
                    A **function** is a rule that gives exactly one output for every input. The inputs form the **domain** and the outputs form the **range**.

                    We write f(x) = 2x + 1 and say "f of x". To find f(3), put 3 in the place of x: f(3) = 2 × 3 + 1 = 7.

                    # Is it a function?
                    - Each student has one date of birth. Student → date of birth **is** a function.
                    - Many students share a birthday. Date → student is **not** a function, because one input has several outputs.

                    # Negative inputs
                    Use brackets when the input is negative. For g(x) = x² − 3x, g(−2) = (−2)² − 3(−2) = 4 + 6 = 10.
                    T],
                ['Tables and graphs of functions', <<<'T'
                    To draw f(x) = x − 2, make a table first.

                    - x = −1 gives −3
                    - x = 0 gives −2
                    - x = 2 gives 0
                    - x = 4 gives 2

                    Plot the points (−1, −3), (0, −2), (2, 0) and (4, 2). They lie on a line. Join them with a ruler.

                    # Reading a graph
                    The graph meets the y-axis where x = 0. It meets the x-axis where f(x) = 0. For this function these points are (0, −2) and (2, 0).

                    **The vertical line test:** if any vertical line meets a graph more than once, the graph does not show a function.
                    T],
            ],
            'practice' => ['Functions', ['For f(x) = 3x − 4, find f(0), f(2) and f(−1).', 'For g(x) = x² + 1, find g(−3).', 'For which x is f(x) = 11, if f(x) = 2x + 5?', 'Make a table for h(x) = 4 − x with x from −1 to 3, and draw the graph.', 'Is "car → owner" a function? Is "owner → car"?']],
            'link' => ['Desmos graphing calculator', 'https://www.desmos.com/calculator', 'Type a function and see its graph. Use it to check graphs that you have drawn by hand.'],
            'homework' => ['Functions and their graphs', 'Show the substitution in questions 1 and 2. Draw question 4 on squared paper if you can.', 20, [
                ['f(x) = 4x − 3. Find f(5).', 5, "f(5) = 4 × 5 − 3\n= 20 − 3 = 17", 'wrote the substitution before calculating', [
                    ["f(5) = 45 − 3 = 42", 1, '4x means 4 times x. With x = 5 that is 20, not 45.'],
                ]],
                ['g(x) = x² − 2x. Find g(−3).', 5, "g(−3) = (−3)² − 2(−3)\n= 9 + 6 = 15", 'used brackets for the negative input', [
                    ["g(−3) = −9 + 6 = −3", 2, '(−3)² is +9: a negative number times itself is positive. Brackets round −3 would have shown this.'],
                    ["g(−3) = 9 − 6 = 3", 3, 'the square is right, but −2 × (−3) is +6, not −6.'],
                ]],
                ['For which x is 3x + 2 = 14, if f(x) = 3x + 2? Say what this means on the graph.', 5, "3x = 12, x = 4\nThe graph goes through (4, 14).", 'connected the solution with a point on the graph', [
                    ["f(14) = 3 × 14 + 2 = 44", 1, 'here 14 is the output, not the input. Solve 3x + 2 = 14.'],
                    ["3x = 12, x = 4", 4, 'the value is right. The second part asks what it means: the point (4, 14) lies on the graph.'],
                ]],
                ['Make a table for h(x) = 2x − 1 with x = −1, 0, 1, 2 and say where the graph meets the y-axis.', 5, "x: −1, 0, 1, 2\nh: −3, −1, 1, 3\nIt meets the y-axis at (0, −1).", 'read the meeting point straight from the table', [
                    ["x: −1, 0, 1, 2\nh: −1, −1, 1, 3\nIt meets the y-axis at (0, −1).", 4, 'check h(−1): 2 × (−1) − 1 = −3.'],
                    ["x: −1, 0, 1, 2\nh: −3, −1, 1, 3\nIt meets the y-axis at x = 0.5", 3, 'your table is right. The y-axis is where x = 0; you gave the point on the x-axis.'],
                ]],
            ], 'Find a function whose graph goes through (0, 3) and (2, 7).'],
        ],
        5 => [
            'name' => 'Coordinate geometry',
            'about' => 'Gradient, distance and midpoint, and the equation of a straight line.',
            'lessons' => [
                ['The gradient of a line', <<<'T'
                    The **gradient** tells how steep a line is. Go from one point to another and compare how far you went up with how far you went to the right.

                    gradient m = (y₂ − y₁) ÷ (x₂ − x₁)

                    > Example: For A(1, 2) and B(4, 8): m = (8 − 2) ÷ (4 − 1) = 6 ÷ 3 = 2.

                    A line that falls from left to right has a negative gradient. A level line has gradient 0.

                    # The equation of a line
                    In y = mx + c, m is the gradient and c tells where the line crosses the y-axis. The line y = 2x − 3 has gradient 2 and crosses the y-axis at −3.

                    Take care to subtract in the same order above and below.
                    T],
                ['Distance and midpoint', <<<'T'
                    The distance between two points is the longest side of a right-angled triangle, so the theorem of Pythagoras gives it.

                    > Example: From P(1, 1) to Q(4, 5) we go 3 to the right and 4 up. The distance is √(3² + 4²) = √25 = 5.

                    The **midpoint** lies half-way. Take the mean of the x-values and the mean of the y-values.

                    > Example: The midpoint of (2, 3) and (8, 7) is ((2 + 8)/2, (3 + 7)/2) = (5, 5).

                    Surveyors use the same two ideas when they place a road or a water pipe on a map.
                    T],
            ],
            'practice' => ['Coordinate geometry', ['Find the gradient of the line through (0, 1) and (3, 10).', 'Find the midpoint of (−2, 4) and (6, 0).', 'Find the distance between (0, 0) and (6, 8).', 'Give the gradient and the y-intercept of y = −x + 4.', 'Write the equation of the line with gradient 3 through (0, −2).']],
            'link' => ['PhET: graphing lines', 'https://phet.colorado.edu/en/simulations/graphing-slope-intercept', 'Move a line and watch how m and c change.'],
            'homework' => ['Lines and distances', 'Write the formula first, then put the numbers in.', 20, [
                ['Find the gradient of the line through A(2, 1) and B(6, 9).', 5, "m = (9 − 1)/(6 − 2)\n= 8/4 = 2", 'wrote the formula before the numbers', [
                    ["m = (6 − 2)/(9 − 1) = 1/2", 2, 'the change in y goes on top. You divided the change in x by the change in y.'],
                ]],
                ['Find the distance between C(1, 2) and D(7, 10).', 5, "6 across, 8 up\n√(36 + 64) = √100 = 10", 'saw the right-angled triangle behind the distance', [
                    ["6 + 8 = 14", 1, '14 is the way along the two sides. The direct distance is √(6² + 8²).'],
                    ["√(36 + 64) = 6 + 8 = 14", 2, 'the formula is right, but √(36 + 64) is √100. Add before you take the root.'],
                ]],
                ['Find the midpoint of (−4, 3) and (2, 7).', 5, "((−4 + 2)/2, (3 + 7)/2)\n= (−1, 5)", 'handled the negative coordinate well', [
                    ["((4 + 2)/2, (3 + 7)/2)\n= (3, 5)", 3, 'the minus sign of −4 got lost: (−4 + 2)/2 = −1.'],
                ]],
                ['A line has gradient −2 and crosses the y-axis at 5. Write its equation and find y for x = 3.', 5, "y = −2x + 5\ny = −6 + 5 = −1", 'moved from words to an equation without a detour', [
                    ["y = 5x − 2\ny = 15 − 2 = 13", 1, 'you exchanged the two numbers. In y = mx + c the gradient stands with x.'],
                    ["y = −2x + 5\ny = 6 + 5 = 11", 4, 'the equation is right. Then −2 × 3 is −6, so y = −1.'],
                ]],
            ], 'Show that (0, 0), (3, 4) and (−4, 3) are the corners of a right-angled triangle.'],
        ],
        6 => [
            'name' => 'Systems of equations',
            'about' => 'Two unknowns and two conditions, solved by substitution and by elimination.',
            'lessons' => [
                ['Solving by substitution', <<<'T'
                    One equation with two unknowns has many solutions. Two equations together usually have one: the point where two lines meet.

                    # Substitution
                    1. Write one unknown with the help of the other.
                    2. Put that into the **other** equation.
                    3. Solve it, and go back for the second unknown.

                    > Example: y = x + 1 and 2x + y = 10.
                    > Put x + 1 in the place of y: 2x + x + 1 = 10, so 3x = 9 and x = 3.
                    > Then y = 3 + 1 = 4. Check: 2 × 3 + 4 = 10.

                    The solution is a pair: (3, 4). One number is only half of it.
                    T],
                ['Solving by elimination', <<<'T'
                    If one unknown has the same number in front of it in both equations, add or subtract the equations to remove it.

                    > Example: 2x + 3y = 13 and 2x + y = 7.
                    > Subtract: 2y = 6, so y = 3. Then 2x + 3 = 7 and x = 2.

                    If the numbers differ, multiply an equation first. Multiply **every** term, also the one on the right.

                    # Which method?
                    Substitution is quick when an equation already begins with x = or y =. Elimination is quick when the equations stand in columns.

                    Parallel lines never meet. A system such as x + y = 3 and x + y = 5 has no solution.
                    T],
            ],
            'practice' => ['Systems of equations', ['Solve y = 2x and x + y = 12.', 'Solve x + y = 9 and x − y = 3.', 'Solve 3x + y = 11 and x + y = 5.', 'Solve 2x + y = 8 and x − 2y = −1.', 'Two teas and one bread cost 40 birr. One tea and one bread cost 25 birr. Find both prices.']],
            'homework' => ['Systems of equations', 'Solve each system. Give both values and check them in both equations.', 20, [
                ['Solve y = x + 2 and x + y = 8.', 5, "x + x + 2 = 8\n2x = 6, x = 3\ny = 5", 'gave both values and used the first equation to find the second', [
                    ["x + x + 2 = 8\n2x = 6, x = 3", 3, 'you stopped half-way. The solution is a pair: put x = 3 into y = x + 2.'],
                ]],
                ['Solve x + y = 10 and x − y = 4.', 5, "Add: 2x = 14, x = 7\ny = 3", 'saw that adding removes y', [
                    ["Add: 2x = 14, x = 7\ny = 17", 4, 'x is right. From 7 + y = 10 you get y = 3; check your result in the first equation.'],
                    ["Subtract: 0 = 6, no solution", 1, 'subtracting gives y − (−y) = 2y on the left, not 0. Adding is easier here.'],
                ]],
                ['Solve 3x + 2y = 16 and x + 2y = 8.', 5, "Subtract: 2x = 8, x = 4\n4 + 2y = 8, y = 2", 'chose to subtract, which removes y at once', [
                    ["Add: 4x = 24, x = 6\ny = 1", 2, 'adding gives 4x + 4y = 24; y has not gone. Subtract the equations instead.'],
                ]],
                ['Four mangoes and two oranges cost 100 birr. One mango and one orange cost 30 birr. Find each price.', 5, "4m + 2r = 100\nm + r = 30, r = 30 − m\n4m + 60 − 2m = 100\nm = 20, r = 10", 'turned the story into two equations before solving', [
                    ["4m + 2r = 100\nm + r = 30\n5m + 3r = 130", 2, 'both equations are right. Adding them removes nothing; replace r by 30 − m.'],
                    ["m = 25, r = 5", 1, 'the two prices do add up to 30, but 4 × 25 + 2 × 5 = 110. Write the equations instead of guessing.'],
                ]],
            ], 'Find the value of k for which 2x + y = 3 and 4x + ky = 5 have no solution.'],
        ],
        7 => [
            'name' => 'Quadratic equations',
            'about' => 'Equations with x²: factorising, and the formula for the rest.',
            'lessons' => [
                ['Solving by factorising', <<<'T'
                    A **quadratic equation** has the form ax² + bx + c = 0, where a is not zero.

                    If a product is zero, one of its factors is zero. That is why we factorise.

                    > Example: x² + 5x + 6 = 0. Which two numbers multiply to 6 and add to 5? They are 2 and 3.
                    > So (x + 2)(x + 3) = 0, and x = −2 or x = −3.

                    # Three warnings
                    - Bring everything to one side first. The rule needs a zero on the right.
                    - The solutions have the **opposite** sign of the numbers in the brackets.
                    - Never divide by x. In x² = 5x you would lose the solution x = 0.
                    T],
                ['The quadratic formula', <<<'T'
                    Some equations do not factorise easily. The formula always works:

                    x = (−b ± √(b² − 4ac)) ÷ 2a

                    > Example: x² − 4x + 1 = 0 has a = 1, b = −4 and c = 1.
                    > b² − 4ac = 16 − 4 = 12, so x = (4 ± √12) ÷ 2 = 2 ± √3.

                    # The discriminant
                    The number D = b² − 4ac tells how many solutions there are.

                    - D > 0: two solutions
                    - D = 0: one solution
                    - D < 0: no real solution, because the square root of a negative number is not real

                    Work out D first. It tells you what to expect.
                    T],
            ],
            'practice' => ['Quadratic equations', ['Solve x² + 7x + 12 = 0.', 'Solve x² − 9 = 0.', 'Solve x² = 6x.', 'Solve x² − 2x − 15 = 0.', 'Work out the discriminant of x² + 2x + 5 = 0. What does it tell you?', 'Solve x² + 2x − 1 = 0 with the formula.']],
            'homework' => ['Quadratic equations', 'Solve questions 1 to 3 by factorising and question 4 with the formula. Write every step: I want to see how you think.', 20, [
                ['Solve x² + 6x + 8 = 0.', 5, "2 × 4 = 8 and 2 + 4 = 6\n(x + 2)(x + 4) = 0\nx = −2 or x = −4", 'found the two numbers and changed their signs for the solutions', [
                    ["(x + 2)(x + 4) = 0\nx = 2 or x = 4", 3, 'the factors are right. For x + 2 = 0 the solution is x = −2. Put x = 2 back and you get 24, not 0.'],
                ]],
                ['Solve x² − 16 = 0.', 5, "x² = 16\nx = 4 or x = −4", 'remembered that there are two square roots', [
                    ["x² = 16\nx = 4", 3, 'there is a second solution: (−4)² is 16 as well.'],
                    ["x² = 16\nx = 8", 1, 'you halved 16. Ask which number times itself gives 16.'],
                ]],
                ['Solve x² = 3x.', 5, "x² − 3x = 0\nx(x − 3) = 0\nx = 0 or x = 3", 'brought everything to one side and kept the solution x = 0', [
                    ["Divide by x:\nx = 3", 2, 'dividing by x loses the solution x = 0. Bring 3x to the left and factorise.'],
                ]],
                ['Solve x² − 2x − 4 = 0 with the formula.', 5, "D = 4 + 16 = 20\nx = (2 ± √20)/2\nx = 1 ± √5", 'worked out the discriminant first and simplified the root', [
                    ["D = 4 − 16 = −12\nNo solution", 2, 'c is −4, so −4ac is +16. The discriminant is 20 and there are two solutions.'],
                    ["D = 4 + 16 = 20\nx = 2 ± √20/2", 3, 'the fraction line belongs under the whole numerator: (2 ± √20)/2 = 1 ± √5.'],
                ]],
            ], 'Two numbers add up to 10 and their product is 21. Which quadratic equation describes them?'],
        ],
        8 => [
            'name' => 'Revision and assessment',
            'about' => 'Putting the first seven weeks together. Bring your corrected homework to every lesson.',
            'lessons' => [
                ['Choosing a method', <<<'T'
                    In a test nobody tells you which method to use. Look at the form first.

                    - One unknown, no square: collect the unknown and divide.
                    - A sign such as < or ≥: the same steps, but watch for division by a negative number.
                    - Two unknowns: you need two equations. Substitute or eliminate.
                    - An x²: bring everything to one side, then factorise or use the formula.

                    # Mixed example
                    > A garden is 3 m longer than it is wide. Its area is 40 m². Let the width be w.
                    > w(w + 3) = 40, so w² + 3w − 40 = 0 and (w + 8)(w − 5) = 0.
                    > w = −8 makes no sense for a length. The garden is 5 m wide and 8 m long.

                    Always ask at the end whether the answer makes sense.
                    T],
                ['Mistakes we made most often', <<<'T'
                    These come from your own homework this semester. Go through them before the quiz.

                    1. **The sign of an inequality.** It turns only when you multiply or divide by a negative number.
                    2. **Brackets.** 2(a + 3) is 2a + 6.
                    3. **Squares of negative numbers.** (−3)² is 9, while −3² is −9.
                    4. **Half a solution.** A system needs both values, and x² = 16 has two solutions.
                    5. **Dividing by x.** It loses the solution x = 0.
                    6. **Adding roots.** √9 + √16 is 7, but √(9 + 16) is 5.

                    Find one of these in your own corrected work and write the correct version next to it.
                    T],
            ],
            'practice' => ['Mixed revision', ['Solve 4(x − 1) = 2x + 10.', 'Solve 7 − 3x > 1.', 'Find the gradient of the line through (−1, 4) and (3, −4).', 'Solve x + 2y = 7 and x − y = 1.', 'Solve x² − x − 6 = 0.', 'For f(x) = x² − 4, find f(−3) and the values of x with f(x) = 0.']],
            'homework' => ['Mixed revision', 'One question from each part of the semester. Work without your notes first, then check with them.', 20, [
                ['Solve 3(x − 2) = x + 8.', 5, "3x − 6 = x + 8\n2x = 14, x = 7", 'opened the bracket and collected x without a slip', [
                    ["3x − 2 = x + 8\n2x = 10, x = 5", 2, 'the 3 multiplies the −2 as well: 3(x − 2) = 3x − 6.'],
                ]],
                ['Solve 9 − 2x > 3.', 5, "−2x > −6\nx < 3", 'turned the inequality sign at the right moment', [
                    ["−2x > −6\nx > 3", 3, 'you divided by −2, so the sign turns: x < 3.'],
                ]],
                ['Solve 2x + y = 11 and x − y = 1.', 5, "Add: 3x = 12, x = 4\ny = 3", 'chose the quickest method', [
                    ["Add: 3x = 12, x = 4", 3, 'find y as well. The solution of a system is a pair.'],
                ]],
                ['Solve x² − 7x + 10 = 0.', 5, "(x − 2)(x − 5) = 0\nx = 2 or x = 5", 'factorised with two negative numbers', [
                    ["(x − 2)(x − 5) = 0\nx = −2 or x = −5", 3, 'from x − 2 = 0 follows x = 2. The signs change once, not twice.'],
                ]],
            ], 'Make a one-page summary of the semester for a friend who was ill.'],
        ],
        9 => [
            'name' => 'Sets and Venn diagrams',
            'about' => 'Describing groups of things and what they have in common.',
            'lessons' => [
                ['Sets, union and intersection', <<<'T'
                    A **set** is a collection of different things. We write its members between braces: A = {2, 4, 6, 8}.

                    - The **union** A ∪ B holds everything that is in A or in B.
                    - The **intersection** A ∩ B holds what is in both.
                    - The **complement** of A holds everything that is not in A.

                    > Example: A = {1, 2, 3, 4} and B = {3, 4, 5}. Then A ∪ B = {1, 2, 3, 4, 5} and A ∩ B = {3, 4}.

                    # A Venn diagram
                    Draw a circle for each set. What belongs to both goes where the circles overlap. Fill in the overlap **first**, then the rest.

                    > In a class of 40, 25 play football, 18 play volleyball and 9 play both. So 16 play only football, 9 only volleyball, and 40 − 16 − 9 − 9 = 6 play neither.
                    T],
            ],
            'homework' => ['Sets and Venn diagrams', 'Draw a Venn diagram for each question. A clear photograph is fine.', 20, [
                ['A = {1, 3, 5, 7}, B = {5, 6, 7}. Write A ∪ B and A ∩ B.', 5, '', '', []],
                ['In a class of 30, 17 like tea, 15 like coffee and 6 like both. How many like neither?', 5, '', '', []],
                ['Write the multiples of 3 below 20 as a set.', 5, '', '', []],
                ['Give two sets whose intersection is empty.', 5, '', '', []],
            ], ''],
        ],
        10 => [
            'name' => 'Statistics',
            'about' => 'Mean, median, mode and range, and what each of them hides.',
            'lessons' => [
                ['Mean, median and mode', <<<'T'
                    Three numbers can stand for a whole list.

                    - The **mean** is the sum divided by how many there are.
                    - The **median** is the middle value of the ordered list.
                    - The **mode** is the value that comes most often.

                    > Example: The marks 4, 7, 7, 8, 9 have mean 35 ÷ 5 = 7, median 7 and mode 7.
                    > Change the 4 into −30 and the median stays 7, but the mean falls to 0.2.

                    One very large or very small value pulls the mean but hardly moves the median. That is why incomes are usually described with the median.

                    The **range** is the largest value minus the smallest. It tells how far the values spread.
                    T],
            ],
        ],
    ],
    'quizzes' => [
        'first' => ['Quiz 1: numbers and equations', [
            ['mc', 'Which of these numbers is irrational?', '√20', ['√25', '0.25', '−7/3'], '20 is not a perfect square, so √20 never ends and never repeats.'],
            ['num', 'Solve 4x = 36.', 9, 32, 'Divide both sides by 4.'],
            ['num', 'Solve 3x − 7 = 11.', 6, 1.33, 'Add 7 to both sides, then divide by 3.'],
            ['tf', 'The equation 2x + 1 = 2x + 3 has no solution.', true, 'Take 2x from both sides: 1 = 3 is never true.'],
            ['sa', 'What do we call the number in front of a variable, such as the 3 in 3x?', ['coefficient', 'the coefficient', 'a coefficient'], 'constant', 'It is the coefficient. A constant stands alone.'],
            ['mc', 'Simplify √75.', '5√3', ['3√5', '25√3', '15√5'], '75 = 25 × 3, so √75 = 5√3.'],
        ]],
        'exam' => ['Mid-semester examination', [
            ['mc', 'Which statement is true?', '0.272727… is rational.', ['√9 is irrational.', 'Every root is irrational.', 'π = 22/7 exactly.'], 'A decimal that repeats can be written as a fraction: here 3/11.'],
            ['num', 'Solve 5(x − 2) = 3x + 6.', 8, 4, '5x − 10 = 3x + 6, so 2x = 16.'],
            ['mc', 'Solve −3x ≥ 9.', 'x ≤ −3', ['x ≥ −3', 'x ≤ 3', 'x ≥ 3'], 'Dividing by −3 turns the sign round.'],
            ['num', 'For f(x) = x² + 2x, find f(−4).', 8, -24, '(−4)² = 16 and 2 × (−4) = −8.'],
            ['mc', 'Which relation is a function from the first to the second?', 'student → date of birth', ['date of birth → student', 'teacher → student taught', 'village → inhabitant'], 'Each student has exactly one date of birth.'],
            ['num', 'What is the gradient of the line through (1, 3) and (5, 11)?', 2, 0.5, '(11 − 3) ÷ (5 − 1) = 2.'],
            ['num', 'What is the distance between (0, 0) and (5, 12)?', 13, 17, '√(25 + 144) = √169.'],
            ['mc', 'Where does y = 3x − 6 meet the x-axis?', '(2, 0)', ['(0, −6)', '(−2, 0)', '(6, 0)'], 'On the x-axis y = 0, so 3x = 6.'],
            ['tf', 'The number 4 is a solution of 2x − 1 ≤ 7.', true, '2 × 4 − 1 = 7, and 7 ≤ 7 is true.'],
            ['num', 'A taxi costs 30 birr plus 12 birr for each kilometre. How many kilometres can you go for 126 birr?', 8, 10.5, '30 + 12k = 126, so 12k = 96.'],
        ]],
        'second' => ['Quiz 2: systems and quadratics', [
            ['num', 'x + y = 12 and x − y = 2. What is x?', 7, 5, 'Add the equations: 2x = 14.'],
            ['mc', 'Solve x² − 5x + 6 = 0.', 'x = 2 or x = 3', ['x = −2 or x = −3', 'x = 1 or x = 6', 'x = 5 or x = 6'], '(x − 2)(x − 3) = 0.'],
            ['num', 'What is the discriminant of x² + 4x + 1 = 0?', 12, 20, 'b² − 4ac = 16 − 4.'],
            ['tf', 'A system of two linear equations always has exactly one solution.', false, 'Parallel lines give none, and the same line twice gives infinitely many.'],
            ['mc', 'What are all solutions of x² = 9x?', 'x = 0 or x = 9', ['x = 9 only', 'x = 3 or x = −3', 'x = 0 only'], 'x(x − 9) = 0. Dividing by x would lose x = 0.'],
        ]],
        'next' => ['Quiz 3: mixed revision', [
            ['num', 'Solve 2(x + 5) = 24.', 7, 9.5, '2x + 10 = 24.'],
            ['mc', 'Solve 6 − x < 2.', 'x > 4', ['x < 4', 'x > −4', 'x < −4'], '−x < −4, and the sign turns.'],
            ['num', 'y = 3x and x + y = 20. What is y?', 15, 5, '4x = 20, so x = 5 and y = 15.'],
            ['tf', 'The line y = 4 has gradient 0.', true, 'It is level.'],
            ['mc', 'How many real solutions has x² + x + 3 = 0?', 'none', ['one', 'two', 'three'], 'The discriminant is 1 − 12 = −11.'],
        ]],
    ],
    // [weeks-day or offset from today, title, text, section or empty]
    'announcements' => [
        ['w1', 'Welcome to Grade 9 Mathematics', "Welcome to the new semester. Bring your exercise book, a ruler and a pencil to every lesson.\n\nEach week has two lessons, a worksheet and a piece of homework. The deadline always stands with the homework. If something keeps you from finishing, write to me before the deadline and not after it.", ''],
        ['w5', 'How to prepare for the mid-semester examination', "The examination is next week, at 9:00. It has ten questions on weeks 1 to 5 and lasts 60 minutes.\n\nStart with your corrected homework: most questions look like the ones you got wrong. Then do the worksheets for inequalities and functions once more without looking at your notes. You may use a calculator.", ''],
        ['w7', 'Results of the mid-semester examination', "The results are in your grades. Many of you were sure with equations. Question 3 caused the most trouble: when you divide an inequality by a negative number, the sign turns round. We will go through it in the next lesson.\n\nIf your result surprised you, come and talk to me. One examination is not the whole semester.", ''],
        ['-1', 'Quadratic equations: what comes next', "Thank you for the homework on quadratic equations. I have started to read it.\n\nIn the next lesson we look at the garden problem from the revision lesson. Read it before you come.", ''],
        ['0', 'Section 9A: revision lesson moved to Room 12', "The revision lesson of Section 9A is in Room 12 this week, because Room 8 is being painted. The time stays the same.", '9A'],
    ],
    // [student, [who writes: t or s, offset in days, hour, text], ...]
    'threads' => [
        ['student001', ['s', -6, 17, "Good afternoon. In the homework on systems of equations I solved question 4 by trying numbers. Is that allowed in the test?"], ['t', -6, 19, "Good evening {name}. Trying numbers can find an answer, but it cannot show that there is no other one. Write the two equations first, then substitute r = 30 − m. You will need only four lines."], ['s', -5, 16, "Thank you, now I see it. I did it again in my exercise book and got 20 and 10."], ['t', -5, 18, "Correct. Keep that page; it is a good example for your revision."]],
        ['student004', ['t', -8, 15, "{name}, your homework on lines and distances has not arrived, and the one before was late as well. Is something making it difficult at the moment?"], ['s', -8, 20, "I am sorry. I helped in my uncle's shop in the evenings. I will do it at the weekend."], ['t', -7, 8, "Thank you for telling me. Submit what you have at the weekend and we will look at the rest together after the last lesson."]],
        ['student011', ['s', -3, 18, "I had to go to the clinic yesterday. Could I have two more days for the quadratic equations?"], ['t', -3, 20, "Of course. You have two more days; the new deadline is on your homework page. Read the lesson on factorising first; the homework follows it closely. I hope you feel better."]],
        ['student024', ['t', -2, 16, "{name}, your homework has become better almost every week since the semester began. In the examination you also did much better than in the first quiz. Would you like some harder problems for the revision week?"], ['s', -2, 18, "Yes please! Thank you."]],
        ['student008', ['s', -1, 17, "In question 4 of the quadratic homework I get a negative number under the root. Is it possible that there is no solution?"]],
    ],
];

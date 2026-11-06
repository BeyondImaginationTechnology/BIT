<?php
declare(strict_types=1);

function math_lesson(string $title, string $focus, string $teaching, string $practice, string $concept, string $example, string $activity, array $extra = []): array {
    return array_merge([
        'title' => $title,
        'focus' => $focus,
        'teaching' => $teaching,
        'practice' => $practice,
        'concept' => $concept,
        'example' => $example,
        'activity' => $activity
    ], $extra);
}

$academyConfig = [
    'slug' => 'beyond-math',
    'title' => 'Beyond Math Academy',
    'icon' => '∑',
    'logo' => '/beyond-math/assets/img/beyond-math-logo.webp',
    'tagline' => 'University Math, CS & Software Engineering Campus',
    'accent' => '#0ea5ff',
    'base' => '/beyond-math/academy.php',
    'css' => '/beyond-math/academy.css?v=20261016-1',
    'headline' => 'Master Calculus, Discrete Math & Computer Science.',
    'description' => 'University entrance prep (VIU, UBC, UVic, SFU), Differential & Integral Calculus, Discrete Math & Logic, and Software Engineering Math. Interactive textbook with live visualizers, code labs, and step-by-step Socratic practice.',
    'default_path' => 'university-cs',
    'group_label' => 'learning tracks',
    'demo_access' => true,
    'disclaimer' => 'Beyond Math provides rigorous university preparation aligned with the British Columbia post-secondary mathematics curriculum, including Pre-Calculus 12 MPT entrance benchmarks, Calculus I/II (MATH 121/122), and Discrete Mathematics (MATH 123 / CPSC 121).',
    'paths' => [
        'university-cs' => [
            'title' => 'University CS & Software Engineering',
            'ages' => 'Undergrad / University Entrance',
            'icon' => '⚡',
            'guide' => 'Comprehensive textbook, interactive function & derivative graphers, Riemann sums, logic proofs, and software engineering math.'
        ],
        'bc-admittance' => [
            'title' => 'BC Entrance & Pre-Calculus 12',
            'ages' => 'High School / Post-Secondary Transition',
            'icon' => '🎯',
            'guide' => 'Master Pre-Calculus 12 and the VIU/BC Math Placement Test (MPT) with focus on functions, trigonometry, and calculus readiness.'
        ],
        'foundations' => [
            'title' => 'Foundations & Early Math',
            'ages' => 'All Ages / Skill Refresh',
            'icon' => '🧮',
            'guide' => 'Number sense, operations, fractions, geometry, and foundational algebra for building core mathematical intuition.'
        ]
    ],
    'tracks' => []
];

// University CS Tracks (5 Modules, 10 Lessons each)
$universityCSTracks = [
    ['title' => 'Differential Calculus (Calculus I / MATH 121)', 'description' => 'Limits, continuity, derivative rules, tangent lines, optimization, Newton’s method, and rate-of-change models in computing.'],
    ['title' => 'Integral Calculus & Series (Calculus II / MATH 122)', 'description' => 'Definite integrals, Riemann sums, substitution, integration by parts, Taylor & Maclaurin series, and numerical integration.'],
    ['title' => 'Discrete Mathematics & Logic (MATH 123 / CPSC 121)', 'description' => 'Propositional logic, truth tables, boolean algebra, induction proofs, set theory, recurrence relations, and graph algorithms.'],
    ['title' => 'Linear Algebra & 3D Math for Engineers', 'description' => 'Vectors, dot/cross products, matrix transformations (scaling, rotation, shear), projection, and 3D graphics pipeline math.'],
    ['title' => 'Algorithms, Complexity & Applied CS Math', 'description' => 'Big-O asymptotic bounds, divide-and-conquer recurrences, master theorem, modular arithmetic, and cryptographic number theory.']
];

// BC Admittance & Pre-Calculus Tracks
$bcAdmittanceTracks = [
    ['title' => 'Functions, Polynomials & Transformations', 'description' => 'Function notation, domain and range, polynomial division, factor theorem, and graph transformations.'],
    ['title' => 'Trigonometry & Unit Circle Mastery', 'description' => 'Radian measure, special triangles, unit circle coordinates, sinusoidal modeling, and trigonometric identities.'],
    ['title' => 'Exponentials & Logarithmic Functions', 'description' => 'Laws of logarithms, exponential growth/decay, solving logarithmic equations, and change of base formula.'],
    ['title' => 'Rational Functions & Asymptotes', 'description' => 'Vertical, horizontal, and slant asymptotes, holes, rational equation solving, and sign charts.'],
    ['title' => 'Calculus Readiness & Diagnostic MPT Prep', 'description' => 'Difference quotients, rate of change intuition, algebraic simplification, and timed VIU/BC entrance challenges.']
];

// Foundations Tracks
$foundationsTracks = [
    ['title' => 'Number Sense & Place Value', 'description' => 'Place value, whole numbers, estimation, number lines, patterns, and mental math strategies.'],
    ['title' => 'Operations & Fractions', 'description' => 'Addition, subtraction, multiplication, division, fractions, decimals, and percentages.'],
    ['title' => 'Algebra Foundations', 'description' => 'Variables, expressions, two-step equations, inequalities, and coordinate plane basics.'],
    ['title' => 'Geometry & Measurement', 'description' => 'Perimeter, area, volume, Pythagorean theorem, and angles.'],
    ['title' => 'Data, Statistics & Problem Solving', 'description' => 'Mean, median, mode, reading charts, probability, and multi-step word problems.']
];

$academyConfig['tracks']['university-cs'] = $universityCSTracks;
$academyConfig['tracks']['bc-admittance'] = $bcAdmittanceTracks;
$academyConfig['tracks']['foundations'] = $foundationsTracks;

// Rich Lesson Content for Module 1 of University CS: Differential Calculus
$academyConfig['rich_lessons']['*']['differential-calculus-calculus-i-math-121'] = [
    math_lesson(
        'What is a Limit? Intuition and Definition',
        'Limits and Convergence',
        'In calculus, a limit examines the behavior of a function f(x) as x approaches a target value c, regardless of whether f(c) is actually defined. In computer science, limits form the mathematical backbone of asymptotic algorithm bounds and numerical convergence.',
        'Evaluate the limit of rational functions as x approaches 2 using algebraic factoring.',
        'A limit asks what height a curve is heading toward, not where it lands. If left-hand and right-hand limits disagree, the two-sided limit does not exist.',
        'Consider f(x) = (x^2 - 4)/(x - 2). When x = 2, f(2) is undefined (0/0). But for all x != 2, factoring gives (x - 2)(x + 2)/(x - 2) = x + 2. As x -> 2, f(x) -> 4.',
        'calc-limit'
    ),
    math_lesson(
        'The Derivative as Instantaneous Rate of Change',
        'Derivative Definition',
        'The derivative f\'(x) is defined as the limit of the difference quotient: lim(h->0) [f(x + h) - f(x)] / h. Geometrically, it is the slope of the tangent line to the curve at that exact instant.',
        'Use the interactive secant-to-tangent visualizer to observe the slope as delta-x shrinks to zero.',
        'Average speed over a distance is a secant slope. Instantaneous velocity at a single millisecond is the tangent derivative.',
        'For f(x) = x^2, the difference quotient is [(x+h)^2 - x^2]/h = [2xh + h^2]/h = 2x + h. Taking the limit as h -> 0 gives f\'(x) = 2x.',
        'calc-tangent'
    ),
    math_lesson(
        'Power Rule, Constant Multiple, and Sum Rule',
        'Differentiation Rules',
        'Rather than evaluating limits manually every time, calculus provides formal differentiation rules. The Power Rule states that d/dx [x^n] = n * x^(n - 1) for any real exponent n.',
        'Differentiate polynomial expressions term by term using the power rule.',
        'Differentiation is a linear operator: the derivative of a sum is the sum of derivatives, and constants factor out cleanly.',
        'd/dx [5x^3 - 4x^2 + 7x - 9] = 5*(3x^2) - 4*(2x) + 7*(1) - 0 = 15x^2 - 8x + 7.',
        'calc-power'
    ),
    math_lesson(
        'The Product Rule and Quotient Rule',
        'Product & Quotient Rules',
        'The derivative of a product is NOT simply the product of derivatives! The Product Rule states: (f * g)\' = f\'*g + f*g\'. The Quotient Rule states: (f / g)\' = (f\'*g - f*g\') / g^2.',
        'Find the derivative of f(x) = (x^2 + 1) * e^x and identify each term.',
        'Think of a growing rectangle with sides f and g: when both expand, area increases by (f * delta_g) + (g * delta_f).',
        'For f(x) = x^2 * sin(x): f\'(x) = (2x)*sin(x) + (x^2)*cos(x).',
        'calc-product'
    ),
    math_lesson(
        'The Chain Rule: Differentiating Composite Functions',
        'Chain Rule',
        'When functions are composed, such as f(g(x)), the rate of change cascades. The Chain Rule states: d/dx [f(g(x))] = f\'(g(x)) * g\'(x). In deep learning and machine learning, backpropagation is nothing more than repeated applications of the Chain Rule.',
        'Differentiate nested compositions like y = (3x^2 - 5)^4 using outer and inner derivatives.',
        'If car A moves twice as fast as car B, and car B moves three times as fast as car C, then car A moves 2 * 3 = 6 times as fast as car C.',
        'For y = sin(x^3): outer function is sin(u), inner is u = x^3. dy/dx = cos(x^3) * (3x^2) = 3x^2 * cos(x^3).',
        'calc-chain'
    ),
    math_lesson(
        'Derivatives of Exponential and Logarithmic Functions',
        'Transcendental Derivatives',
        'The natural exponential e^x is unique: it is its own derivative (d/dx [e^x] = e^x). The derivative of the natural log is d/dx [ln(x)] = 1/x for x > 0. These functions model compound growth, decay, information entropy, and runtime complexities.',
        'Differentiate expressions containing combinations of e^(kx) and ln(x).',
        'Euler’s number e (~2.71828) is the base whose slope at x = 0 is exactly 1.',
        'For f(x) = ln(x^2 + 4): by Chain Rule, f\'(x) = [1 / (x^2 + 4)] * (2x) = 2x / (x^2 + 4).',
        'calc-transcendental'
    ),
    math_lesson(
        'Critical Points, Extrema, and Curve Sketching',
        'Optimization & Analysis',
        'A critical point occurs where f\'(x) = 0 or f\'(x) is undefined. By the First Derivative Test, if f\'(x) changes sign from positive to negative, f(x) has a local maximum; if negative to positive, a local minimum.',
        'Find the local extrema of cubic and quartic functions by setting f\'(x) = 0.',
        'When a function reaches its peak or valley, its slope momentarily flattens out to zero.',
        'For f(x) = x^3 - 3x: f\'(x) = 3x^2 - 3 = 3(x - 1)(x + 1). Critical points at x = 1 and x = -1. f(-1) = 2 (local max), f(1) = -2 (local min).',
        'calc-extrema'
    ),
    math_lesson(
        'Applied Optimization in Software Engineering',
        'Applied Optimization',
        'Software engineers optimize buffer memory, network throughput, rendering batch sizes, and server latency. Calculus provides mathematical proof of optimal dimensions, costs, and thresholds.',
        'Model and solve an algorithm resource optimization problem to minimize total latency.',
        'Formulate a single objective function in one variable, find critical points, and test endpoints.',
        'A database worker pool has cost C(n) = 2n + 50/n per second. To minimize cost: C\'(n) = 2 - 50/n^2 = 0 => 2n^2 = 50 => n^2 = 25 => n = 5 workers.',
        'calc-optimization'
    ),
    math_lesson(
        'Newton-Raphson Method & Numerical Roots',
        'Numerical Computing',
        'When equations cannot be solved algebraically (such as high-degree polynomials or transcendental equations), computers use iterative calculus algorithms. Newton’s method uses the tangent line: x_(n+1) = x_n - f(x_n) / f\'(x_n).',
        'Step through 3 iterations of Newton’s method to approximate sqrt(7).',
        'A linear tangent line approximates the true curve near the guess, stepping closer to the zero with quadratic convergence.',
        'To find sqrt(7), solve f(x) = x^2 - 7 = 0. f\'(x) = 2x. Formula: x_(n+1) = x_n - (x_n^2 - 7)/(2x_n) = (x_n + 7/x_n)/2. Starting at x_0 = 3: x_1 = (3 + 7/3)/2 = 2.6667; x_2 = 2.6458 (true sqrt(7) = 2.64575).',
        'calc-newton'
    ),
    math_lesson(
        'Calculus I Capstone: Gradient Descent & Loss Minimization',
        'Machine Learning Math',
        'Gradient Descent is the foundational optimization algorithm in AI and machine learning. By computing the derivative (or gradient) of a loss function L(w), we update model weights in the direction opposite to the slope: w := w - alpha * L\'(w).',
        'Run the interactive gradient descent visualizer to tune learning rates and converge on the global minimum.',
        'The negative derivative points in the direction of steepest descent. The learning rate alpha controls step size.',
        'For Mean Squared Error loss L(w) = (w - 3)^2: L\'(w) = 2(w - 3). If w = 8 and alpha = 0.1: w_new = 8 - 0.1 * [2(8 - 3)] = 8 - 1.0 = 7.0. Step by step, w approaches 3.',
        'calc-gradient'
    )
];

// Rich Lesson Content for Module 1 of BC Admittance: Functions & Transformations
$academyConfig['rich_lessons']['*']['functions-polynomials-transformations'] = [
    math_lesson(
        'Function Notation, Domain, and Range',
        'Foundations of Pre-Calc 12',
        'A function is a relation where each input x maps to exactly one output f(x). In university mathematics and software type systems, functions represent strict mappings between a Domain and a Co-domain.',
        'State the natural domain of rational and square root functions where division by zero or negative radicands must be avoided.',
        'Division by zero is undefined; square roots of negative numbers are non-real. Exclude restricted values from the domain.',
        'For f(x) = sqrt(2x - 6) / (x - 5): we need 2x - 6 >= 0 => x >= 3, and x != 5. Domain is [3, 5) U (5, infinity).',
        'pc-domain'
    ),
    math_lesson(
        'Horizontal & Vertical Function Transformations',
        'Graph Transformations',
        'Given y = f(x), the transformed curve y = a * f(b(x - h)) + k shifts horizontally by h, vertically by k, stretches vertically by factor a, and horizontally by 1/|b|.',
        'Predict the vertex and axis of symmetry after multiple transformations.',
        'Inside modifications affect x in reverse: (x - h) shifts right by h. Outside modifications affect y directly.',
        'Starting with f(x) = x^2, the function g(x) = 2(x - 3)^2 + 4 stretches vertically by 2, shifts right 3, and shifts up 4. The vertex moves from (0,0) to (3,4).',
        'pc-transform'
    ),
    math_lesson(
        'Polynomial Division and Remainder Theorem',
        'Polynomial Algebra',
        'Dividing a polynomial P(x) by (x - c) yields a quotient Q(x) and remainder R: P(x) = (x - c)*Q(x) + R. The Remainder Theorem states that P(c) = R.',
        'Use synthetic division to compute the quotient and remainder of cubic polynomials.',
        'Evaluating P(c) directly gives the exact remainder without having to perform the entire long division.',
        'For P(x) = 2x^3 - 5x^2 + x - 7 divided by (x - 2): P(2) = 2(8) - 5(4) + 2 - 7 = 16 - 20 + 2 - 7 = -9. Remainder is -9.',
        'pc-remainder'
    ),
    math_lesson(
        'Factor Theorem and Finding Real Roots',
        'Factoring Higher-Degree Polynomials',
        'The Factor Theorem is a direct consequence of the Remainder Theorem: (x - c) is a factor of P(x) if and only if P(c) = 0. The Rational Root Theorem provides candidate rational roots p/q.',
        'Factor completely a 3rd degree polynomial by testing integer factors of the constant term.',
        'Once one root c is discovered, factor out (x - c) to reduce the polynomial to a quadratic that can be solved with the quadratic formula.',
        'For P(x) = x^3 - 4x^2 + x + 6: test x = -1 => (-1)^3 - 4(-1)^2 + (-1) + 6 = -1 - 4 - 1 + 6 = 0! So (x + 1) is a factor. Dividing yields (x^2 - 5x + 6) = (x - 2)(x - 3). Complete factorization: (x + 1)(x - 2)(x - 3).',
        'pc-factor'
    ),
    math_lesson(
        'Calculus Readiness: Simplifying Difference Quotients',
        'MPT / Pre-Calc 12 Bridge',
        'The single most important algebraic skill for university calculus entrance is simplifying [f(x + h) - f(x)] / h without making sign or expansion errors.',
        'Expand, simplify, and cancel the factor h in difference quotients.',
        'The variable h in the denominator MUST cancel out completely before taking limits.',
        'For f(x) = 3x^2 - 2x: f(x+h) = 3(x+h)^2 - 2(x+h) = 3x^2 + 6xh + 3h^2 - 2x - 2h. Subtract f(x): 6xh + 3h^2 - 2h. Divide by h: 6x + 3h - 2.',
        'pc-diffquotient'
    )
];

// Rich Lesson Content for Module 1 of Foundations: Number Sense
$academyConfig['rich_lessons']['*']['number-sense-place-value'] = [
    math_lesson(
        'Build Numbers with Place Value',
        'Place Value',
        'A digit’s position tells us how much it is worth. In 347, the 3 means 3 hundreds, the 4 means 4 tens, and the 7 means 7 ones.',
        'Build the target number by changing its hundreds, tens, and ones.',
        'Numbers are built from groups of hundreds, tens, and ones. Moving one place left makes a digit ten times as valuable.',
        '582 = 5 hundreds + 8 tens + 2 ones = 500 + 80 + 2.',
        'place-value'
    ),
    math_lesson(
        'Compare and Order on a Number Line',
        'Number Line',
        'Numbers increase as you move right and decrease as you move left. Equal spaces represent equal changes.',
        'Move the marker to the requested number on the coordinate line.',
        'A number line turns number size and distance into something visual.',
        'On a line from 0 to 100 marked by tens, 70 belongs at the seventh mark after zero.',
        'number-line'
    )
];

$academyConfig['scripts'] = '<script src="/beyond-math/assets/js/learning-center.js?v=20261016-1" defer></script><script src="/beyond-math/assets/js/app.js?v=20261016-1" defer></script>';

// Load the shared Learning Academy engine
$academyEngineCandidates = [
    dirname(__DIR__, 2) . '/lib/core/includes/learning-academy.php',
    dirname(__DIR__, 3) . '/lib/core/includes/learning-academy.php',
    dirname(__DIR__) . '/includes/learning-academy.php'
];
$loaded = false;
foreach ($academyEngineCandidates as $candidate) {
    if (is_file($candidate)) {
        require $candidate;
        $loaded = true;
        break;
    }
}
if (!$loaded) {
    throw new RuntimeException('Unable to locate learning-academy.php engine.');
}

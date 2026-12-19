<?php
// /common/beu_data.php
// Authoritative Bihar Engineering University (BEU / AKU Patna) B.Tech Branches, 3-Era Regulations & 8-Semester Curriculum

function get_beu_regulation_eras(): array {
    return [
        'ALL' => 'All Regulations (Old AKU + Mid + Latest)',
        'Old AKU (2018–2023)' => 'Old Regulation (AKU 2018–2023)',
        'Revised Mid/Latest BEU (2024–2028)' => 'Mid / Revised BEU (2022–2028)',
        'Latest BEU NEP (2025–2030)' => 'Latest BEU NEP (2025–2030)'
    ];
}

function get_beu_branches(): array {
    return [
        'CSE'   => ['name' => 'Computer Science & Engineering', 'short' => 'CSE', 'icon' => 'fa-laptop-code', 'color' => 'from-cyan-500 to-indigo-600'],
        'CE'    => ['name' => 'Civil Engineering', 'short' => 'Civil', 'icon' => 'fa-building', 'color' => 'from-emerald-500 to-teal-600'],
        'ME'    => ['name' => 'Mechanical Engineering', 'short' => 'Mech', 'icon' => 'fa-cogs', 'color' => 'from-amber-500 to-orange-600'],
        'EE'    => ['name' => 'Electrical Engineering', 'short' => 'EE', 'icon' => 'fa-bolt', 'color' => 'from-yellow-500 to-amber-600'],
        'ECE'   => ['name' => 'Electronics & Communication', 'short' => 'ECE', 'icon' => 'fa-microchip', 'color' => 'from-violet-500 to-purple-600'],
        'AI/ML' => ['name' => 'CSE (AI & Machine Learning)', 'short' => 'AI/ML', 'icon' => 'fa-brain', 'color' => 'from-pink-500 to-rose-600']
    ];
}

/**
 * Full 22-Branch BEU Patna Grid Catalog for 4-Step Branch -> Sem -> Subject -> Detail Drilldown
 */
function get_beu_grid_branches(): array {
    return [
        'CSE'   => ['name' => 'Computer Science & Engineering', 'short' => 'CSE', 'icon' => 'fa-laptop', 'tile' => 'bg-blue-600', 'color' => 'from-blue-600 to-indigo-600', 'parent' => 'CSE', 'pdf_code' => 'CSE'],
        'CE'    => ['name' => 'Civil Engineering', 'short' => 'CIVIL', 'icon' => 'fa-city', 'tile' => 'bg-emerald-600', 'color' => 'from-emerald-500 to-green-600', 'parent' => 'CE', 'pdf_code' => 'CE'],
        'ECE'   => ['name' => 'Electronics & Communication', 'short' => 'ECE', 'icon' => 'fa-microchip', 'tile' => 'bg-purple-600', 'color' => 'from-violet-500 to-purple-600', 'parent' => 'ECE', 'pdf_code' => 'ECE'],
        'EE'    => ['name' => 'Electrical Engineering', 'short' => 'EE', 'icon' => 'fa-bolt', 'tile' => 'bg-amber-600', 'color' => 'from-amber-500 to-yellow-600', 'parent' => 'EE', 'pdf_code' => 'EE'],
        'EEE'   => ['name' => 'Electrical & Electronics (EEE)', 'short' => 'EEE', 'icon' => 'fa-plug', 'tile' => 'bg-pink-600', 'color' => 'from-pink-500 to-rose-600', 'parent' => 'EE', 'pdf_code' => 'EEE'],
        'ME'    => ['name' => 'Mechanical Engineering', 'short' => 'ME', 'icon' => 'fa-robot', 'tile' => 'bg-orange-600', 'color' => 'from-orange-500 to-red-600', 'parent' => 'ME', 'pdf_code' => 'ME'],
        'IT'    => ['name' => 'Information Technology (IT)', 'short' => 'IT', 'icon' => 'fa-server', 'tile' => 'bg-sky-600', 'color' => 'from-sky-500 to-blue-600', 'parent' => 'CSE', 'pdf_code' => 'IT'],
        'CHE'   => ['name' => 'Chemical Engineering', 'short' => 'CHEMICAL', 'icon' => 'fa-flask', 'tile' => 'bg-teal-600', 'color' => 'from-teal-500 to-cyan-600', 'parent' => 'ME', 'pdf_code' => 'CHE'],
        'MIN'   => ['name' => 'Mining Engineering', 'short' => 'MINING', 'icon' => 'fa-hard-hat', 'tile' => 'bg-yellow-700', 'color' => 'from-yellow-600 to-amber-700', 'parent' => 'CE', 'pdf_code' => 'MIN'],
        'MTE'   => ['name' => 'Mechatronics Engineering', 'short' => 'MECHATRONICS', 'icon' => 'fa-cogs', 'tile' => 'bg-orange-700', 'color' => 'from-orange-600 to-amber-700', 'parent' => 'ME', 'pdf_code' => 'MTE'],
        'AE'    => ['name' => 'Aeronautical Engineering', 'short' => 'AERO', 'icon' => 'fa-rocket', 'tile' => 'bg-sky-600', 'color' => 'from-sky-500 to-indigo-600', 'parent' => 'ME', 'pdf_code' => 'AE'],
        'CHLT'  => ['name' => 'Chemical (Leather Tech)', 'short' => 'LEATHER', 'icon' => 'fa-layer-group', 'tile' => 'bg-purple-600', 'color' => 'from-purple-500 to-fuchsia-600', 'parent' => 'ME', 'pdf_code' => 'CHLT'],
        'FPP'   => ['name' => 'Food Processing & Tech', 'short' => 'FOOD TECH', 'icon' => 'fa-utensils', 'tile' => 'bg-rose-600', 'color' => 'from-rose-500 to-pink-600', 'parent' => 'ME', 'pdf_code' => 'FPP'],
        'FTS'   => ['name' => 'Fire Technology & Safety', 'short' => 'FIRE SAFETY', 'icon' => 'fa-fire', 'tile' => 'bg-red-600', 'color' => 'from-red-500 to-orange-600', 'parent' => 'CE', 'pdf_code' => 'FTS'],
        'EIE'   => ['name' => 'Electronics & Instrumentation', 'short' => 'INSTRUMENT', 'icon' => 'fa-tachometer-alt', 'tile' => 'bg-cyan-700', 'color' => 'from-cyan-600 to-teal-700', 'parent' => 'ECE', 'pdf_code' => 'EIE'],
        'BRE'   => ['name' => 'Biomedical & Robotics', 'short' => 'BIOMEDICAL', 'icon' => 'fa-heartbeat', 'tile' => 'bg-pink-600', 'color' => 'from-pink-600 to-rose-600', 'parent' => 'ECE', 'pdf_code' => 'BRE'],
        'RA'    => ['name' => 'Robotics & Automation', 'short' => 'ROBOTICS', 'icon' => 'fa-microchip', 'tile' => 'bg-indigo-600', 'color' => 'from-indigo-500 to-blue-700', 'parent' => 'ME', 'pdf_code' => 'RA'],
        'AI/ML' => ['name' => 'CSE (AI & Machine Learning)', 'short' => 'CSE (AI/ML)', 'icon' => 'fa-brain', 'tile' => 'bg-violet-600', 'color' => 'from-violet-500 to-purple-600', 'parent' => 'AI/ML', 'pdf_code' => 'AIML'],
        'DS'    => ['name' => 'CSE (Data Science)', 'short' => 'CSE (Data)', 'icon' => 'fa-chart-line', 'tile' => 'bg-blue-600', 'color' => 'from-blue-500 to-cyan-600', 'parent' => 'AI/ML', 'pdf_code' => 'DS'],
        'IOT'   => ['name' => 'CSE (Internet of Things)', 'short' => 'CSE (IoT)', 'icon' => 'fa-wifi', 'tile' => 'bg-emerald-600', 'color' => 'from-emerald-500 to-teal-600', 'parent' => 'CSE', 'pdf_code' => 'IOT'],
        'CS'    => ['name' => 'CSE (Cyber Security)', 'short' => 'CSE (Cyber)', 'icon' => 'fa-shield-alt', 'tile' => 'bg-red-600', 'color' => 'from-red-500 to-rose-600', 'parent' => 'CSE', 'pdf_code' => 'CS'],
        'CECA'  => ['name' => 'Civil (Computer App)', 'short' => 'CIVIL (CA)', 'icon' => 'fa-drafting-compass', 'tile' => 'bg-green-700', 'color' => 'from-green-600 to-emerald-700', 'parent' => 'CE', 'pdf_code' => 'CECA'],
    ];
}

function beu_resolve_grid_branch(string $code): string {
    $c = strtoupper(trim($code));
    $all = get_beu_grid_branches();
    if (isset($all[$c])) return $c;
    if ($c === 'AIML') return 'AI/ML';
    if ($c === 'CIVIL') return 'CE';
    if ($c === 'MECH') return 'ME';
    if ($c === 'FTM') return 'FPP';
    return 'CSE';
}

function beu_resource_description(array $row): string {
    $desc = trim((string)($row['description'] ?? ''));
    if ($desc !== '') return $desc;
    $cat = strtolower(trim((string)($row['doc_category'] ?? 'organizer')));
    $br = trim((string)($row['branch'] ?? 'BEU'));
    $sem = intval($row['semester'] ?? 1);
    $subj = trim((string)($row['subject'] ?? 'Engineering'));
    $yr = trim((string)($row['paper_year'] ?? '2019–2025'));
    $labels = [
        'pyq' => "Official BEU / AKU Patna B.Tech Semester-$sem ($br) Previous Year University Exam Question Paper for $subj ($yr). Helpful for exam pattern, important repeated questions & marking weightage.",
        'organizer' => "Chapter-wise Solved University Organizer & Answer Bank for BEU $br Semester-$sem ($subj). Covers high-frequency end-semester short & long solved answers.",
        'notes' => "Structured lecture notes & handwritten study material for BEU B.Tech $br Semester-$sem — $subj. Covers complete syllabus units, diagrams & exam derivations.",
        'book' => "Recommended B.Tech Engineering reference textbook / handbook for $br Semester-$sem ($subj) aligned with Bihar Engineering University syllabus.",
        'syllabus' => "Official Bihar Engineering University (BEU Patna) B.Tech $br Semester-$sem detailed subject syllabus, credit structure & topic units."
    ];
    return $labels[$cat] ?? $labels['organizer'];
}

function get_beu_syllabus_catalog(): array {
    if (!function_exists('get_beu_extended_curriculum') && file_exists(__DIR__ . '/beu_syllabus_extended.php')) {
        require_once __DIR__ . '/beu_syllabus_extended.php';
    }
    // 1st Year Common Foundation (Group A & Group B per BEU/AICTE guidelines)
    $sem1_common_b = [
        ['code' => '100101', 'name' => 'Basic Electrical Engineering', 'credits' => 4, 'type' => 'Theory', 'units' => [
            'Unit 1: DC Circuits' => 'Kirchhoff laws, Superposition, Thevenin, Norton & Maximum Power Transfer theorems.',
            'Unit 2: AC Circuits' => 'RMS & average values, phasor representation, RLC series/parallel, resonance, power factor.',
            'Unit 3: Transformers' => 'Magnetic circuits, BH curve, equivalent circuit, losses, voltage regulation & efficiency.',
            'Unit 4: Electrical Machines' => '3-phase & 1-phase induction motors, DC machines, synchronous generators.',
            'Unit 5: Electrical Installations' => 'LT switchgear: SFU, MCB, ELCB, MCCB, earthing & energy calculation.'
        ]],
        ['code' => '100102', 'name' => 'Engineering Mathematics - I', 'credits' => 4, 'type' => 'Theory', 'units' => [
            'Unit 1: Calculus' => 'Rolle & Mean Value theorems, Taylor/Maclaurin series, indeterminate forms, L\'Hospital rule.',
            'Unit 2: Sequences & Series' => 'Convergence tests, power series, Fourier series basics.',
            'Unit 3: Multivariable Calculus' => 'Partial derivatives, total derivative, Jacobian, maxima/minima, Lagrange multipliers.',
            'Unit 4: Matrices' => 'Rank, inverse, linear systems, eigenvalues, eigenvectors, Cayley-Hamilton theorem.'
        ]],
        ['code' => '100103', 'name' => 'Engineering Physics', 'credits' => 4, 'type' => 'Theory', 'units' => [
            'Unit 1: Wave Optics' => 'Interference, Young double slit, Newton rings, Michelson interferometer, diffraction.',
            'Unit 2: Lasers & Fiber Optics' => 'Einstein A & B coefficients, He-Ne & CO2 lasers, optical fiber numerical aperture.',
            'Unit 3: Quantum Mechanics' => 'Black body radiation, Compton effect, de-Broglie waves, Schrodinger wave equation.'
        ]],
        ['code' => '100104', 'name' => 'Communicative English', 'credits' => 3, 'type' => 'Theory', 'units' => [
            'Unit 1: Grammar & Vocabulary' => 'Word formation, voice, narration, common errors.',
            'Unit 2: Technical Writing' => 'Precis, report writing, formal emails, resume & presentation skills.'
        ]]
    ];

    $sem2_common_b = [
        ['code' => '100201', 'name' => 'Programming for Problem Solving (C)', 'credits' => 4, 'type' => 'Theory', 'units' => [
            'Unit 1: Algorithms & Flowcharts' => 'Flowchart, pseudocode, compilation, variables, data types, operators.',
            'Unit 2: Branching & Loops' => 'if-else, switch, while, for, do-while, break & continue.',
            'Unit 3: Arrays & Strings' => '1D/2D arrays, matrix operations, string handling functions, searching & sorting.',
            'Unit 4: Functions & Recursion' => 'Call by value/reference, passing arrays, recursive factorial/Fibonacci.',
            'Unit 5: Pointers, Structures & Files' => 'Pointers, dynamic memory allocation, structures, unions, file I/O.'
        ]],
        ['code' => '100202', 'name' => 'Engineering Mathematics - II', 'credits' => 4, 'type' => 'Theory', 'units' => [
            'Unit 1: Multiple Integrals' => 'Double & triple integrals, change of order, polar/cylindrical coordinates.',
            'Unit 2: Ordinary Differential Equations' => 'Exact, linear, Bernoulli, higher-order linear ODEs with constant coefficients.',
            'Unit 3: Vector Calculus' => 'Gradient, divergence, curl, Green, Gauss divergence & Stokes theorems.'
        ]],
        ['code' => '100203', 'name' => 'Engineering Chemistry', 'credits' => 4, 'type' => 'Theory', 'units' => [
            'Unit 1: Atomic & Molecular Structure' => 'MO theory, crystal field theory, band theory of solids.',
            'Unit 2: Electrochemistry & Corrosion' => 'Nernst equation, batteries, fuel cells, corrosion prevention.',
            'Unit 3: Polymers & Water Technology' => 'Hardness of water, EDTA method, biodegradable polymers.'
        ]],
        ['code' => '100204', 'name' => 'Engineering Graphics & Workshop', 'credits' => 3, 'type' => 'Practical', 'units' => [
            'Unit 1: Projections' => 'Orthographic & isometric projections of points, lines, planes and solids.',
            'Unit 2: Workshop Practices' => 'Fitting, carpentry, welding, sheet metal & CNC basics.'
        ]]
    ];

    $sem1_common_a = [
        ['code' => '100102', 'name' => 'Engineering Mathematics - I', 'credits' => 4, 'type' => 'Theory', 'units' => $sem1_common_b[1]['units']],
        ['code' => '100203', 'name' => 'Engineering Chemistry', 'credits' => 4, 'type' => 'Theory', 'units' => $sem2_common_b[2]['units']],
        ['code' => '100201', 'name' => 'Programming for Problem Solving (C)', 'credits' => 4, 'type' => 'Theory', 'units' => $sem2_common_b[0]['units']],
        ['code' => '100105', 'name' => 'Engineering Mechanics', 'credits' => 4, 'type' => 'Theory', 'units' => [
            'Unit 1: Force Systems & Equilibrium' => 'Coplanar forces, Lami theorem, free body diagrams, support reactions.',
            'Unit 2: Trusses & Friction' => 'Method of joints/sections, belt & wedge friction, centroid & moment of inertia.',
            'Unit 3: Kinematics & Kinetics' => 'Projectile motion, D\'Alembert principle, work-energy & impulse-momentum.'
        ]]
    ];

    $sem2_common_a = [
        ['code' => '100202', 'name' => 'Engineering Mathematics - II', 'credits' => 4, 'type' => 'Theory', 'units' => $sem2_common_b[1]['units']],
        ['code' => '100103', 'name' => 'Engineering Physics', 'credits' => 4, 'type' => 'Theory', 'units' => $sem1_common_b[2]['units']],
        ['code' => '100101', 'name' => 'Basic Electrical Engineering', 'credits' => 4, 'type' => 'Theory', 'units' => $sem1_common_b[0]['units']],
        ['code' => '100104', 'name' => 'Communicative English', 'credits' => 3, 'type' => 'Theory', 'units' => $sem1_common_b[3]['units']]
    ];

    $make = function(string $code, string $name, int $credits, string $type, string $u1, string $u2, string $u3 = ''): array {
        $units = ['Unit 1: Core Concepts' => $u1, 'Unit 2: Analysis & Design' => $u2];
        if ($u3 !== '') $units['Unit 3: Advanced Applications'] = $u3;
        return ['code' => $code, 'name' => $name, 'credits' => $credits, 'type' => $type, 'units' => $units];
    };

    $base_catalog = [
        'CSE' => [
            1 => $sem1_common_b,
            2 => $sem2_common_b,
            3 => [
                $make('105301', 'Data Structures & Algorithms', 4, 'Theory', 'Arrays, stacks, queues, circular queues, recursion & asymptotic complexity.', 'Singly/doubly/circular linked lists, trees, BST, AVL rotations & heap sort.', 'Graph representations, BFS, DFS, shortest paths & hashing.'),
                $make('105302', 'Object Oriented Programming (C++)', 3, 'Theory', 'Classes, objects, constructors, destructors, friend functions & operator overloading.', 'Single/multiple/hybrid inheritance, virtual base class, polymorphism & virtual functions.', 'Templates, exception handling & STL containers.'),
                $make('105303', 'Analog & Digital Electronics', 4, 'Theory', 'Diode/BJT biasing, op-amps, number systems, Boolean laws & K-Map simplification.', 'Combinational circuits: MUX, DEMUX, adders, encoders/decoders; sequential flip-flops, counters & registers.'),
                $make('105304', 'Mathematics - III (PDE & Probability)', 4, 'Theory', 'First & second order PDEs, wave & heat equations.', 'Probability axioms, Bayes theorem, Binomial, Poisson, Normal distributions & curve fitting.')
            ],
            4 => [
                $make('105401', 'Computer Organization & Architecture', 4, 'Theory', 'Instruction cycle, addressing modes, ALU design, Booth multiplication & floating-point arithmetic.', 'Hardwired vs microprogrammed control, pipelining, hazards, cache & virtual memory mapping.'),
                $make('105402', 'Formal Language & Automata Theory', 3, 'Theory', 'DFA, NFA, epsilon-NFA, regular expressions, Myhill-Nerode & pumping lemma.', 'CFG, CNF, GNF, pushdown automata, Turing machines & decidability.'),
                $make('105403', 'Design & Analysis of Algorithms', 4, 'Theory', 'Asymptotic notation, recurrence relations, Master theorem, divide & conquer.', 'Greedy (Knapsack, Huffman, MST), Dynamic Programming (LCS, Matrix Chain, 0/1 Knapsack).', 'Backtracking, branch & bound, NP-completeness.'),
                $make('105404', 'Database Management Systems (DBMS)', 4, 'Theory', 'ER diagrams, relational algebra, SQL DDL/DML, joins, views & triggers.', 'Functional dependencies, 1NF–BCNF normalization, ACID transactions, 2PL & deadlock recovery.'),
                $make('105405', 'Operating Systems', 4, 'Theory', 'Process states, CPU scheduling (FCFS, SJF, RR, Priority), threads & IPC.', 'Semaphores, critical section, Banker deadlock avoidance, paging, segmentation & disk scheduling.')
            ],
            5 => [
                $make('105501', 'Computer Networks', 4, 'Theory', 'OSI & TCP/IP models, physical media, framing, CRC, sliding window & MAC protocols.', 'IPv4/IPv6 subnetting, routing (RIP, OSPF, BGP), TCP congestion control, DNS & HTTP.'),
                $make('105502', 'Software Engineering', 3, 'Theory', 'SDLC models (Waterfall, Agile, Spiral), SRS documentation & DFD.', 'Software design, coupling/cohesion, COCOMO estimation, black/white-box testing.'),
                $make('105503', 'Web Technology', 3, 'Theory', 'HTML5, CSS3, responsive layouts, JavaScript DOM & asynchronous fetch.', 'Server-side PHP/Node.js, REST APIs, sessions, authentication & SQL security.'),
                $make('105504', 'Discrete Mathematics', 4, 'Theory', 'Sets, relations, posets, Hasse diagrams, propositional & predicate logic.', 'Group theory, rings, recurrence relations, generating functions & graph coloring.')
            ],
            6 => [
                $make('105601', 'Compiler Design', 4, 'Theory', 'Lexical analysis, finite automata, LL(1) & LR/LALR bottom-up parsers.', 'Syntax-directed translation, intermediate three-address code, DAG & code optimization.'),
                $make('105602', 'Artificial Intelligence', 4, 'Theory', 'Intelligent agents, BFS/DFS, A*, AO*, minimax & alpha-beta pruning.', 'First-order logic, resolution, Bayesian networks & rule-based expert systems.'),
                $make('105603', 'Cryptography & Network Security', 3, 'Theory', 'Classical ciphers, AES, DES, RSA, Diffie-Hellman key exchange.', 'SHA hashing, digital signatures, X.509 certificates, TLS & firewalls.')
            ],
            7 => [
                $make('105701', 'Cloud Computing', 3, 'Theory', 'IaaS/PaaS/SaaS models, virtualization, hypervisors, containers & Kubernetes.', 'Cloud storage, load balancing, serverless computing & cloud security.'),
                $make('105702', 'Machine Learning', 4, 'Theory', 'Linear & logistic regression, gradient descent, bias-variance tradeoff.', 'SVM, decision trees, random forests, k-means clustering & neural networks.'),
                $make('105703', 'Industrial Training & Project - I', 4, 'Practical', 'Requirement analysis, system architecture & prototype development.', 'Technical documentation & faculty panel evaluation.')
            ],
            8 => [
                $make('105801', 'Big Data Analytics / Distributed Systems', 3, 'Theory', 'Hadoop HDFS, MapReduce, Spark RDDs & NoSQL architectures.', 'Consensus algorithms, replication, CAP theorem & distributed transactions.'),
                $make('105802', 'Major Project - II & Comprehensive Viva', 8, 'Practical', 'Full-stack implementation, testing, deployment & thesis submission.', 'External university viva-voce examination.')
            ]
        ],
        'CE' => [
            1 => $sem1_common_a,
            2 => $sem2_common_a,
            3 => [
                $make('101301', 'Strength of Materials (Solid Mechanics)', 4, 'Theory', 'Stress-strain curves, elastic constants, thermal stresses & Mohr circle.', 'Shear force & bending moment diagrams, bending & shear stresses in beams, torsion & columns.'),
                $make('101302', 'Surveying & Geomatics', 3, 'Theory', 'Chain, compass & plane table surveying, levelling & contouring.', 'Theodolite traversing, tachometry, curves, total station & GIS basics.'),
                $make('101303', 'Fluid Mechanics', 4, 'Theory', 'Fluid properties, manometry, hydrostatic forces, buoyancy & metacentric height.', 'Continuity, Euler & Bernoulli equations, Venturimeter, laminar/turbulent flow & boundary layer.'),
                $make('101304', 'Building Construction & Materials', 3, 'Theory', 'Bricks, stones, cement hydration, concrete grades & timber.', 'Foundations, masonry bonds, arches, lintels, stairs & damp proofing.')
            ],
            4 => [
                $make('101401', 'Structural Analysis - I', 4, 'Theory', 'Static & kinematic indeterminacy, strain energy, Castigliano theorems & three-hinged arches.', 'Slope deflection, moment distribution & influence line diagrams.'),
                $make('101402', 'Geotechnical Engineering - I', 4, 'Theory', 'Three-phase soil system, Atterberg limits, soil classification & compaction.', 'Permeability, seepage flow nets, consolidation & Mohr-Coulomb shear strength.'),
                $make('101403', 'Hydraulics & Open Channel Flow', 4, 'Theory', 'Uniform flow (Chezy & Manning), most economical channel sections, specific energy.', 'Hydraulic jump, GVF profiles & impulse turbines/centrifugal pumps.'),
                $make('101404', 'Engineering Geology', 3, 'Theory', 'Mineralogy, igneous/sedimentary/metamorphic rocks, folds & faults.', 'Geological investigations for dams, tunnels & earthquake zones of Bihar.')
            ],
            5 => [
                $make('101501', 'Design of Concrete Structures (RCC)', 4, 'Theory', 'IS 456 limit state design, singly & doubly reinforced beams, T-beams.', 'Shear, bond, one-way/two-way slabs, axially/eccentrically loaded columns & isolated footings.'),
                $make('101502', 'Transportation Engineering', 4, 'Theory', 'Highway geometric design, sight distance, superelevation & horizontal/vertical curves.', 'Bituminous mix design, CBR flexible & rigid pavement design, traffic signal design.'),
                $make('101503', 'Environmental Engineering - I', 4, 'Theory', 'Water demand forecasting, intake structures, coagulation, sedimentation & rapid sand filtration.', 'Disinfection, distribution networks (Hardy-Cross) & wastewater characteristics.')
            ],
            6 => [
                $make('101601', 'Design of Steel Structures', 4, 'Theory', 'IS 800 limit state method, bolted & welded connections, tension members.', 'Compression members, laced/battened columns, plate girders & roof trusses.'),
                $make('101602', 'Hydrology & Water Resources (Irrigation)', 4, 'Theory', 'Precipitation, infiltration, unit hydrograph, flood routing & Lacey regime theory.', 'Crop water requirements (duty-delta), weirs, barrages, canal headworks & earthen/gravity dams.'),
                $make('101603', 'Foundation Engineering', 3, 'Theory', 'Soil exploration, SPT, Terzaghi/Meyerhof bearing capacity.', 'Pile foundations, group efficiency, earth pressure (Rankine/Coulomb) & retaining walls.')
            ],
            7 => [
                $make('101701', 'Estimation, Costing & Valuation', 3, 'Theory', 'Long-wall/short-wall & center-line quantity estimation, bar bending schedules.', 'Rate analysis, tender contracts, PWD specifications & property valuation.'),
                $make('101702', 'Construction Planning & Management', 3, 'Theory', 'CPM & PERT network scheduling, crashing, resource leveling.', 'Construction equipment, safety & quality control.'),
                $make('101703', 'Internship & Project - I', 4, 'Practical', 'Field survey / structural CAD design & site internship.', 'Interim review presentation.')
            ],
            8 => [
                $make('101801', 'Prestressed Concrete & Earthquake Design', 3, 'Theory', 'Pre-tensioning, post-tensioning losses & IS 1893 seismic base shear.', 'Ductile detailing of RC frames (IS 13920).'),
                $make('101802', 'Major Project - II & Viva', 8, 'Practical', 'Complete civil engineering design/research thesis.', 'External BEU viva-voce.')
            ]
        ],
        'ME' => [
            1 => $sem1_common_a,
            2 => $sem2_common_a,
            3 => [
                $make('102301', 'Engineering Thermodynamics', 4, 'Theory', 'Zeroth & First laws, steady flow energy equation, Kelvin-Planck & Clausius statements.', 'Entropy, Carnot cycle, exergy, pure substance steam tables & Rankine/Brayton cycles.'),
                $make('102302', 'Fluid Mechanics & Hydraulic Machines', 4, 'Theory', 'Fluid statics, kinematics, Bernoulli equation, Navier-Stokes & dimensional analysis.', 'Pelton, Francis & Kaplan turbines; centrifugal & reciprocating pumps.'),
                $make('102303', 'Materials Science & Metallurgy', 3, 'Theory', 'Crystal structures, imperfections, iron-carbon phase diagram & TTT curves.', 'Heat treatment (annealing, normalizing, hardening), non-ferrous alloys & NDT.'),
                $make('102304', 'Strength of Materials', 4, 'Theory', 'Axial/shear stresses, bending moment diagrams, flexure formula & torsion.', 'Deflection of beams, Euler buckling & thin/thick pressure vessels.')
            ],
            4 => [
                $make('102401', 'Kinematics of Machines', 4, 'Theory', 'Mechanisms, Grashof law, velocity/acceleration polygons & Coriolis component.', 'Cams, follower profiles, involute gear teeth & epicyclic gear trains.'),
                $make('102402', 'Applied Thermodynamics', 4, 'Theory', 'Otto, Diesel & Dual air-standard cycles; steam nozzles & impulse/reaction turbines.', 'Reciprocating air compressors & gas turbine cycles with regeneration.'),
                $make('102403', 'Manufacturing Processes', 4, 'Theory', 'Sand/die casting, gating design, welding (TIG, MIG, resistance) & defects.', 'Rolling, forging, extrusion, sheet metal blanking & Merchant metal cutting circle.'),
                $make('102404', 'Engineering Metrology & Instrumentation', 3, 'Theory', 'Limits, fits, tolerances (ISO), vernier, micrometer, sine bar & comparators.', 'Surface roughness, optical flats, strain gauges & thermocouples.')
            ],
            5 => [
                $make('102501', 'Dynamics of Machines', 4, 'Theory', 'Static/dynamic force analysis, turning moment diagrams & flywheels.', 'Governors (Watt, Porter, Hartnell), balancing of rotating/reciprocating masses & gyroscopes.'),
                $make('102502', 'Heat & Mass Transfer', 4, 'Theory', 'Conduction (1D steady, fins, lumped capacitance), convection & Nusselt correlations.', 'LMTD/NTU heat exchangers, blackbody radiation, shape factors & Fick diffusion.'),
                $make('102503', 'Design of Machine Elements', 4, 'Theory', 'Theories of failure, Goodman/Soderberg fatigue design, shafts, keys & couplings.', 'Bolted/welded joints, helical springs & sliding/rolling contact bearings.')
            ],
            6 => [
                $make('102601', 'Internal Combustion Engines & Gas Turbines', 4, 'Theory', 'SI & CI engine combustion, knocking, octane/cetane ratings & carburetion/MPFI.', 'Supercharging, turbocharging, emissions & performance testing.'),
                $make('102602', 'CAD/CAM & Automation', 3, 'Theory', '2D/3D geometric transformations, Bezier/B-spline curves, FEA basics.', 'CNC G-codes/M-codes, part programming, robotics & FMS.'),
                $make('102603', 'Mechanical Vibrations', 3, 'Theory', 'Single-DOF free, damped & forced vibrations, resonance & vibration isolation.', 'Two-DOF systems & Dunkerley/Rayleigh natural frequency methods.')
            ],
            7 => [
                $make('102701', 'Refrigeration & Air Conditioning', 4, 'Theory', 'Bell-Coleman, vapour compression & vapour absorption refrigeration cycles.', 'Psychrometric chart, cooling load estimation & duct design.'),
                $make('102702', 'Operations Research & Industrial Engg', 3, 'Theory', 'Linear programming (Simplex), transportation & assignment models.', 'PERT/CPM, inventory EOQ & queuing theory.'),
                $make('102703', 'Industrial Training & Project - I', 4, 'Practical', 'CAD/thermal design prototype & plant training.', 'Departmental seminar.')
            ],
            8 => [
                $make('102801', 'Power Plant Engineering / Mechatronics', 3, 'Theory', 'Thermal, hydro, nuclear & solar power plant economics & load curves.', 'Sensors, actuators, PLC ladder logic & microcontrollers.'),
                $make('102802', 'Major Project - II & Viva', 8, 'Practical', 'Fabrication/simulation thesis & external viva.', 'BEU final assessment.')
            ]
        ],
        'EE' => [
            1 => $sem1_common_b,
            2 => $sem2_common_b,
            3 => [
                $make('103301', 'Electrical Circuit Analysis', 4, 'Theory', 'Mesh/nodal analysis, graph theory, Laplace transform transient analysis.', 'Two-port parameters (Z, Y, ABCD, h), network synthesis & 3-phase unbalanced loads.'),
                $make('103302', 'Electrical Machines - I', 4, 'Theory', 'Electromechanical energy conversion, DC generators & motors, speed control & braking.', 'Single-phase & three-phase transformers, vector groups, Scott connection & parallel operation.'),
                $make('103303', 'Analog Electronic Circuits', 4, 'Theory', 'Diode clippers/clampers, BJT/MOSFET small-signal amplifiers, feedback & oscillators.', 'Op-amp applications: inverting, integrator, differentiator, active filters & 555 timer.'),
                $make('103304', 'Engineering Electromagnetics', 3, 'Theory', 'Vector calculus, Gauss law, Laplace/Poisson equations & Biot-Savart law.', 'Faraday law, Maxwell equations, Poynting theorem & uniform plane waves.')
            ],
            4 => [
                $make('103401', 'Electrical Machines - II', 4, 'Theory', 'Three-phase induction motors, circle diagram, starting & speed control.', 'Synchronous generators (alternators), voltage regulation, V-curves & synchronous motors.'),
                $make('103402', 'Power Systems - I (Apparatus)', 4, 'Theory', 'Overhead line parameters (R, L, C), ABCD parameters of short/medium/long lines.', 'Insulators, string efficiency, underground cables, corona & symmetrical fault analysis.'),
                $make('103403', 'Digital Electronics & Logic Design', 3, 'Theory', 'Logic families, K-Map, combinational MSI circuits, flip-flops, counters & FSMs.', 'ADC/DAC converters & semiconductor memories.'),
                $make('103404', 'Signals & Systems', 4, 'Theory', 'LTI systems, convolution, Fourier series/transform & Laplace transform.', 'Z-transform, ROC, sampling theorem & discrete-time systems.')
            ],
            5 => [
                $make('103501', 'Power Systems - II (Operation & Control)', 4, 'Theory', 'Load flow analysis (Gauss-Seidel, Newton-Raphson), unsymmetrical faults & sequence networks.', 'Economic load dispatch, AGC & equal-area transient stability criterion.'),
                $make('103502', 'Power Electronics', 4, 'Theory', 'SCR, MOSFET, IGBT characteristics, controlled rectifiers (1-phase & 3-phase).', 'DC-DC choppers (Buck, Boost, Buck-Boost) & PWM voltage source inverters.'),
                $make('103503', 'Control Systems', 4, 'Theory', 'Transfer functions, block diagrams, signal flow graphs, time-domain & steady-state error.', 'Routh-Hurwitz, root locus, Bode/Nyquist plots, PID controllers & state-space analysis.')
            ],
            6 => [
                $make('103601', 'Switchgear & Power System Protection', 4, 'Theory', 'Circuit breakers (SF6, vacuum), arc interruption, Buchholz & differential relays.', 'Distance protection, overcurrent relays & lightning arresters.'),
                $make('103602', 'Microprocessors & Microcontrollers', 4, 'Theory', '8085/8086 architecture, instruction set, interrupts & assembly programming.', '8051 microcontroller timers, serial UART & peripheral interfacing.'),
                $make('103603', 'Electrical Measurements & Instrumentation', 3, 'Theory', 'PMMC, dynamometer wattmeters, energy meters & AC/DC bridges.', 'CT/PT instrument transformers, CRO & transducers.')
            ],
            7 => [
                $make('103701', 'Electric Drives', 4, 'Theory', 'Four-quadrant drive dynamics, chopper & converter fed DC drives.', 'V/f control & vector control of induction and synchronous motor drives.'),
                $make('103702', 'High Voltage / Renewable Energy Systems', 3, 'Theory', 'Breakdown in gases/liquids/solids, Marx impulse generator & HV testing.', 'Solar PV MPPT, wind energy conversion & smart microgrids.'),
                $make('103703', 'Industrial Training & Project - I', 4, 'Practical', 'Substation/plant training & hardware/MATLAB Simulink modeling.', 'Project proposal seminar.')
            ],
            8 => [
                $make('103801', 'FACTS & Smart Grid Technologies', 3, 'Theory', 'SVC, STATCOM, TCSC, UPFC & HVDC transmission links.', 'PMU, SCADA & smart metering.'),
                $make('103802', 'Major Project - II & Viva', 8, 'Practical', 'Hardware/simulation prototype, thesis & external viva.', 'Final BEU assessment.')
            ]
        ],
        'ECE' => [
            1 => $sem1_common_b,
            2 => $sem2_common_b,
            3 => [
                $make('104301', 'Electronic Devices & Semiconductor Physics', 4, 'Theory', 'Energy bands, carrier transport, PN junction diode, BJT & MOSFET physics.', 'LED, solar cell, photodiode & fabrication processes.'),
                $make('104302', 'Digital System Design', 4, 'Theory', 'Boolean minimization, Quine-McCluskey, combinational & synchronous sequential circuits.', 'Verilog HDL modeling, FSMs & FPGA architecture.'),
                $make('104303', 'Network Theory', 4, 'Theory', 'Node/mesh, Laplace transients, two-port networks & Foster/Cauer synthesis.', 'Resonance & magnetically coupled circuits.'),
                $make('104304', 'Signals & Systems', 4, 'Theory', 'Continuous/discrete LTI systems, Fourier, Laplace & Z-transforms.', 'Sampling theorem & spectral analysis.')
            ],
            4 => [
                $make('104401', 'Analog Circuits', 4, 'Theory', 'BJT/MOSFET multistage amplifiers, frequency response, feedback & power amplifiers.', 'Oscillators, op-amp precision circuits & active filters.'),
                $make('104402', 'Microprocessors & Microcontrollers', 4, 'Theory', '8086 architecture, memory segmentation, interrupts & 8255/8253 interfacing.', '8051 & ARM Cortex-M embedded programming.'),
                $make('104403', 'Analog & Digital Communication', 4, 'Theory', 'AM, DSB-SC, SSB, FM, superheterodyne receivers & noise performance.', 'PCM, DPCM, ASK, FSK, PSK, QAM & Shannon channel capacity.'),
                $make('104404', 'Electromagnetic Waves', 3, 'Theory', 'Maxwell equations, wave propagation in dielectrics/conductors & Poynting vector.', 'Transmission lines, Smith chart & rectangular waveguides.')
            ],
            5 => [
                $make('104501', 'Digital Signal Processing (DSP)', 4, 'Theory', 'DFT, radix-2 FFT, circular convolution & IIR/FIR digital filter design.', 'Quantization effects & DSP processor architectures.'),
                $make('104502', 'Linear Control Systems', 4, 'Theory', 'Time-response, stability, root locus, Bode/Nyquist & state-variable models.', 'Lag/lead compensators & controllability/observability.'),
                $make('104503', 'Computer Communication Networks', 3, 'Theory', 'Data link framing, Ethernet, IP routing, TCP/UDP & network security.', 'Wireless LANs & IoT protocols (MQTT, CoAP).')
            ],
            6 => [
                $make('104601', 'VLSI Design', 4, 'Theory', 'CMOS inverter VTC, static/dynamic power, stick diagrams & layout design rules.', 'Combinational/sequential CMOS logic, SRAM/DRAM & ASIC flow.'),
                $make('104602', 'Antenna & Wave Propagation', 4, 'Theory', 'Dipole, array factor, Yagi-Uda, parabolic dish & microstrip patch antennas.', 'Ground, sky & space wave propagation.'),
                $make('104603', 'Embedded Systems & IoT', 3, 'Theory', 'RTOS scheduling, I2C/SPI/UART buses & sensor interfacing.', 'Cloud IoT telemetry & edge deployment.')
            ],
            7 => [
                $make('104701', 'Wireless & Mobile Communication', 4, 'Theory', 'Cellular frequency reuse, fading channels, CDMA, OFDM & 4G/5G NR.', 'MIMO & beamforming basics.'),
                $make('104702', 'Optical Fiber / Microwave Engineering', 3, 'Theory', 'Optical fiber attenuation, dispersion, WDM, klystrons, magnetrons & S-parameters.', 'Microwave passive components & directional couplers.'),
                $make('104703', 'Industrial Training & Project - I', 4, 'Practical', 'Embedded/VLSI/RF design & simulation.', 'Interim review.')
            ],
            8 => [
                $make('104801', 'Satellite & Radar Systems', 3, 'Theory', 'Orbital mechanics, link budget, radar range equation & Doppler radar.', 'GPS & remote sensing.'),
                $make('104802', 'Major Project - II & Viva', 8, 'Practical', 'Hardware/VLSI/Communication project & thesis.', 'BEU external viva-voce.')
            ]
        ],
        'AI/ML' => [
            1 => $sem1_common_b,
            2 => $sem2_common_b,
            3 => [
                $make('151301', 'Data Structures & Algorithms', 4, 'Theory', 'Linear/non-linear data structures, trees, heaps & graph traversal.', 'Complexity analysis, hashing & sorting.'),
                $make('151302', 'Python Programming for Data Science', 4, 'Theory', 'Python data structures, OOP, NumPy vectorization & Pandas DataFrames.', 'Data cleaning, Matplotlib/Seaborn visualization & file handling.'),
                $make('151303', 'Linear Algebra & Probability for AI', 4, 'Theory', 'Vector spaces, eigenvalues, SVD & matrix calculus.', 'Conditional probability, Bayes rule, distributions & hypothesis testing.'),
                $make('151304', 'Digital Logic & Computer Architecture', 3, 'Theory', 'Boolean logic, combinational/sequential circuits & CPU/GPU architecture.', 'Memory hierarchy & SIMD parallelism.')
            ],
            4 => [
                $make('151401', 'Artificial Intelligence Foundations', 4, 'Theory', 'Informed/uninformed search, A*, CSPs & adversarial game search.', 'Propositional/first-order logic, planning & probabilistic reasoning.'),
                $make('151402', 'Database Management & Warehousing', 4, 'Theory', 'Relational model, SQL, normalization, transactions & indexing.', 'NoSQL document stores, OLAP cubes & ETL pipelines.'),
                $make('151403', 'Design & Analysis of Algorithms', 4, 'Theory', 'Divide & conquer, greedy, dynamic programming & graph optimization.', 'Approximation & randomized algorithms.'),
                $make('151404', 'Operating Systems', 4, 'Theory', 'Process scheduling, deadlocks, memory paging & Linux shell.', 'Concurrency & multi-threading.')
            ],
            5 => [
                $make('151501', 'Machine Learning', 4, 'Theory', 'Supervised regression/classification, SVM, decision trees & ensemble bagging/boosting.', 'Unsupervised clustering, PCA, k-means & evaluation metrics.'),
                $make('151502', 'Computer Networks & Distributed AI', 3, 'Theory', 'TCP/IP, REST APIs, distributed inference & model serving.', 'Network security & edge AI.'),
                $make('151503', 'Optimization Techniques for ML', 3, 'Theory', 'Convex optimization, SGD, Momentum, RMSProp & Adam.', 'Regularization & hyperparameter tuning.')
            ],
            6 => [
                $make('151601', 'Deep Learning & Neural Networks', 4, 'Theory', 'Backpropagation, CNNs, ResNets, RNNs, LSTMs & Transformers.', 'Attention mechanisms, PyTorch/TensorFlow training & transfer learning.'),
                $make('151602', 'Natural Language Processing (NLP)', 4, 'Theory', 'Tokenization, TF-IDF, Word2Vec, BERT & sequence-to-sequence models.', 'Large Language Models, RAG & prompt engineering.'),
                $make('151603', 'Computer Vision', 3, 'Theory', 'Image filtering, edge detection, SIFT, YOLO object detection & U-Net segmentation.', 'Vision Transformers & OpenCV.')
            ],
            7 => [
                $make('151701', 'Reinforcement Learning & Generative AI', 4, 'Theory', 'MDPs, Q-learning, Deep Q-Networks & Policy Gradients.', 'GANs, VAEs, Diffusion models & AI ethics.'),
                $make('151702', 'MLOps & Cloud Deployment', 3, 'Theory', 'Docker, model versioning, CI/CD for ML & FastAPI inference.', 'Monitoring drift & scaling.'),
                $make('151703', 'Internship & AI Project - I', 4, 'Practical', 'Real-world ML dataset pipeline & model evaluation.', 'Seminar review.')
            ],
            8 => [
                $make('151801', 'Big Data & Scalable AI Systems', 3, 'Theory', 'Apache Spark MLlib, vector databases & distributed training.', 'AI safety & governance.'),
                $make('151802', 'Major AI Project - II & Viva', 8, 'Practical', 'End-to-end deployed AI application & thesis.', 'External BEU viva-voce.')
            ]
        ]
    ];

    // Merge complete Old AKU (2018-2023), Mid Revised (2022-2026) & Latest (2024-2030) subjects from verified curriculum
    if (function_exists('get_beu_extended_curriculum')) {
        $ext = get_beu_extended_curriculum();
        $y1 = $ext['year_1'] ?? [];

        // Enrich Sem 1 & Sem 2 with branch-specific Physics, Math & 2025-26 UHV/Web/IKS additions
        $y1_extras_s1 = $y1['revised_2025_2026_additions'] ?? [];
        foreach (['CSE', 'CE', 'ME', 'EE', 'ECE', 'AI/ML'] as $brKey) {
            $brMatch = ($brKey === 'AI/ML') ? 'CSE' : (($brKey === 'EE') ? 'EE' : $brKey);
            foreach (($y1['mathematics_year_1'] ?? []) as $mSub) {
                $ms = (int)($mSub['sem'] ?? 1);
                if (stripos($mSub['branch'] ?? '', $brMatch) !== false) {
                    $exists = array_filter($base_catalog[$brKey][$ms], fn($x) => $x['code'] === $mSub['code']);
                    if (empty($exists)) {
                        $base_catalog[$brKey][$ms][] = [
                            'code' => $mSub['code'], 'name' => $mSub['name'], 'credits' => 4, 'type' => 'Theory',
                            'era' => 'Revised Mid/Latest BEU (2024–2028)', 'pyq_alias' => '',
                            'units' => ['Syllabus Coverage' => $mSub['name'] . ' — Official BEU/AKU branch-specific mathematics modules & solved problems.']
                        ];
                    }
                }
            }
            foreach (($y1['physics_cycle_subjects'] ?? []) as $pSub) {
                if (!empty($pSub['branch']) && stripos($pSub['branch'], $brMatch) !== false) {
                    $semPhys = in_array($brKey, ['CE', 'ME'], true) ? 1 : 2;
                    $pCode = $semPhys === 1 ? ($pSub['code_sem1'] ?? '') : ($pSub['code_sem2'] ?? '');
                    if ($pCode !== '' && empty(array_filter($base_catalog[$brKey][$semPhys], fn($x) => $x['code'] === $pCode))) {
                        $base_catalog[$brKey][$semPhys][] = [
                            'code' => $pCode, 'name' => $pSub['name'], 'credits' => 4, 'type' => 'Theory',
                            'era' => 'Old AKU (2018–2023)', 'pyq_alias' => '',
                            'units' => ['Modules' => $pSub['name'] . ' — Core branch engineering physics cycle theory & derivations.']
                        ];
                    }
                }
            }
            foreach ($y1_extras_s1 as $idx => $addSub) {
                $targetSem = ($idx === 0) ? 1 : 2;
                if (empty(array_filter($base_catalog[$brKey][$targetSem], fn($x) => $x['code'] === $addSub['code']))) {
                    $base_catalog[$brKey][$targetSem][] = [
                        'code' => $addSub['code'], 'name' => $addSub['name'], 'credits' => 2, 'type' => 'Theory',
                        'era' => 'Latest BEU NEP (2025–2030)', 'pyq_alias' => '',
                        'units' => ['New NEP / Revised Addition' => $addSub['name'] . ' (2025–2026 Revised BEU Curriculum).']
                    ];
                }
            }
        }

        // Enrich Sem 3-8 across CSE, CE, ME, EE, ECE (plus AI/ML inheriting core CSE legacy/revised)
        foreach (($ext['branches'] ?? []) as $brKey => $semMap) {
            foreach ($semMap as $semNum => $subList) {
                if (!isset($base_catalog[$brKey][$semNum])) $base_catalog[$brKey][$semNum] = [];
                $existingCodes = array_flip(array_map(fn($x) => $x['code'], $base_catalog[$brKey][$semNum]));
                $existingNames = array_flip(array_map(fn($x) => strtolower(trim($x['name'])), $base_catalog[$brKey][$semNum]));

                foreach ($subList as $sub) {
                    $c = trim($sub['code'] ?? '');
                    $nLower = strtolower(trim($sub['name'] ?? ''));
                    if (isset($existingCodes[$c]) || isset($existingNames[$nLower])) {
                        // Tag existing entry cleanly with pyq_alias & era if missing
                        foreach ($base_catalog[$brKey][$semNum] as &$curRow) {
                            if ($curRow['code'] === $c || strtolower(trim($curRow['name'])) === $nLower) {
                                if (empty($curRow['era'])) $curRow['era'] = $sub['era'];
                                if (empty($curRow['pyq_alias']) && !empty($sub['pyq_alias'])) $curRow['pyq_alias'] = $sub['pyq_alias'];
                            }
                        }
                        unset($curRow);
                        continue;
                    }
                    $aliasNote = !empty($sub['pyq_alias']) ? (' (Equivalent Old AKU PYQ Code: ' . $sub['pyq_alias'] . ')') : '';
                    $base_catalog[$brKey][$semNum][] = [
                        'code' => $c,
                        'name' => $sub['name'],
                        'credits' => (int)($sub['credits'] ?? 3),
                        'type' => $sub['type'] ?? 'Theory',
                        'era' => $sub['era'] ?? 'Revised Mid/Latest BEU (2024–2028)',
                        'pyq_alias' => $sub['pyq_alias'] ?? '',
                        'units' => [
                            'Complete BEU Modules' => $sub['name'] . $aliasNote . ' — Covers full BEU/AKU university exam modules, previous year questions & standard textbooks.'
                        ]
                    ];
                }
            }
        }
    }

    return $base_catalog;
}

function seed_beu_full_ecosystem(PDO $db): array {
    $branches = get_beu_branches();
    $catalog = get_beu_syllabus_catalog();
    $stats = ['courses' => 0, 'organizers' => 0, 'notices' => 0, 'pdfs_fixed' => ensure_real_sample_pdfs()];

    // 1. Seed flagship BEU courses across branches using available assets
    $course_defs = [
        [
            'title' => 'Basic Electrical Engineering (BEE 100101) - BEU Sem 1/2',
            'mrp' => 999, 'price' => 299, 'category' => 'BEU Sem 1 & 2 (Common)', 'image' => 'bee_cover.jpg',
            'description' => 'Complete BEU Bihar 1st Year BEE course: DC Network Theorems, AC Phasors, Transformers, Induction Motors & Switchgear with unit-wise PDFs & MCQs.',
            'chapters' => [
                ['Unit 1: DC Network Theorems', 'BEE_Unit_1_DC_Network_Theorems.pdf', 'BEE Unit 1 - DC Network Theorems Notes', 'https://www.youtube.com/watch?v=MC5_O96Q20M'],
                ['Unit 2: AC Circuits & Phasors', 'BEE_Unit_2_AC_Circuits.pdf', 'BEE Unit 2 - AC Circuits Complete Notes', 'https://www.youtube.com/watch?v=vN9aR2wKv0U']
            ]
        ],
        [
            'title' => 'Programming for Problem Solving (C 100201) - BEU',
            'mrp' => 799, 'price' => 199, 'category' => 'BEU Sem 1 & 2 (Common)', 'image' => 'pps_cover.jpg',
            'description' => 'Master C Programming for BEU Semester exams: Flowcharts, Loops, Arrays, Strings, Pointers, Structures & File I/O with solved PYQs.',
            'chapters' => [
                ['Unit 1: Algorithms & Flowcharts', 'PPS_Unit_1_Algorithms_Flowcharts.pdf', 'PPS Unit 1 - Algorithms & Flowcharts', 'https://www.youtube.com/watch?v=KJgsSFOSQv0'],
                ['Unit 2: Control Statements & Loops', 'PPS_Unit_2_Control_Statements.pdf', 'PPS Unit 2 - Control Statements', ''],
                ['Unit 3: Arrays & Strings', 'PPS_Unit_3_Arrays_and_Strings.pdf', 'PPS Unit 3 - Arrays & Strings', '']
            ]
        ],
        [
            'title' => 'Data Structures & Algorithms (DSA 105301) - BEU CSE Sem 3',
            'mrp' => 1199, 'price' => 0, 'category' => 'BEU CSE / IT', 'image' => 'dsa_cover.jpg',
            'description' => 'Free BEU 3rd Sem DSA Starter Batch covering Arrays, Linked Lists, Stacks, Queues, Trees & Graphs + Placement Practice.',
            'chapters' => [
                ['Unit 1: Linear Data Structures', 'DSA_Unit_1_Linear_Data_Structures.pdf', 'DSA Unit 1 - Linear Data Structures', 'https://www.youtube.com/watch?v=RBSGKlAvoiM'],
                ['Unit 2: Trees and Graphs', 'DSA_Unit_2_Trees_and_Graphs.pdf', 'DSA Unit 2 - Trees & Graphs', '']
            ]
        ],
        [
            'title' => 'Civil Engineering Core Pack (SOM, FM & Surveying) - BEU Sem 3/4',
            'mrp' => 1299, 'price' => 349, 'category' => 'BEU Civil', 'image' => 'bee_cover.jpg',
            'description' => 'Tailored for BEU Civil Engineering 3rd & 4th Sem: Strength of Materials, Fluid Mechanics, Surveying & Structural Analysis solved numericals.',
            'chapters' => [
                ['Unit 1: Stress, Strain & SFD/BMD', 'BEE_Unit_1_DC_Network_Theorems.pdf', 'SOM Quick Formula & Theorem Sheet', 'https://www.youtube.com/watch?v=nQ9N04o7Q4g'],
                ['Unit 2: Fluid Statics & Bernoulli', 'BEE_Unit_2_AC_Circuits.pdf', 'Fluid Mechanics Revision Notes', '']
            ]
        ],
        [
            'title' => 'Mechanical Engineering (Thermodynamics & KOM) - BEU Sem 3/4',
            'mrp' => 1199, 'price' => 299, 'category' => 'BEU Mechanical', 'image' => 'pps_cover.jpg',
            'description' => 'BEU Mechanical Engineering core batch covering Laws of Thermodynamics, Entropy, Cycles, Kinematics & Manufacturing.',
            'chapters' => [
                ['Unit 1: Zeroth & First Law of Thermodynamics', 'PPS_Unit_1_Algorithms_Flowcharts.pdf', 'Thermodynamics Formula Handbook', 'https://www.youtube.com/watch?v=8N1BxHgso_Q']
            ]
        ],
        [
            'title' => 'Electrical & ECE Machines + Circuits Masterclass - BEU',
            'mrp' => 1199, 'price' => 299, 'category' => 'BEU Electrical / ECE', 'image' => 'dsa_cover.jpg',
            'description' => 'Circuit Analysis, Electrical Machines, Analog Electronics & Signals Systems for BEU EE & ECE Sem 3–5.',
            'chapters' => [
                ['Unit 1: DC & AC Machine Fundamentals', 'BEE_Unit_1_DC_Network_Theorems.pdf', 'Machines & Networks Core Notes', 'https://www.youtube.com/watch?v=LAtPHANEfQo']
            ]
        ]
    ];

    foreach ($course_defs as $cd) {
        $chk = $db->prepare("SELECT id FROM courses WHERE title = ?");
        $chk->execute([$cd['title']]);
        if ($chk->fetch()) continue;

        $db->prepare("INSERT INTO courses (title, mrp, price, category, description, image) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$cd['title'], $cd['mrp'], $cd['price'], $cd['category'], $cd['description'], $cd['image']]);
        $cid = (int)$db->lastInsertId();
        $stats['courses']++;

        $first = true;
        foreach ($cd['chapters'] as $ch) {
            $db->prepare("INSERT INTO chapters (course_id, title) VALUES (?, ?)")->execute([$cid, $ch[0]]);
            $chid = (int)$db->lastInsertId();

            $db->prepare("INSERT INTO notes (chapter_id, title, filename, is_free_preview) VALUES (?, ?, ?, ?)")
                ->execute([$chid, $ch[2], $ch[1], $first ? 1 : 0]);

            if (!empty($ch[3])) {
                $db->prepare("INSERT INTO videos (chapter_id, title, filename, video_url, is_free_preview) VALUES (?, ?, 'LINKED', ?, 1)")
                    ->execute([$chid, $ch[0] . ' (Demo Lecture)', $ch[3]]);
            }

            $db->prepare("INSERT INTO quiz_questions (chapter_id, question, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([
                    $chid,
                    "BEU Exam Check ({$ch[0]}): What carries maximum weightage in BEU 14-mark long questions?",
                    "Neat labeled diagram, assumptions & step-by-step derivation",
                    "Only final numeric answer without units",
                    "Skipping formulas",
                    "Writing unrelated theory",
                    "A",
                    "BEU evaluators award full step-marking for clean block/circuit diagrams, standard SI units, and derivations."
                ]);
            $first = false;
        }
    }

    // 2. Seed PYQ Organizers across ALL 6 BEU Branches & Key Semesters (if empty)
    if ((int)$db->query("SELECT COUNT(*) FROM organizers_db")->fetchColumn() === 0) {
        $ins_org = $db->prepare("INSERT INTO organizers_db (branch, semester, subject, title, paper_year, file_url) VALUES (?, ?, ?, ?, ?, ?)");
        $sample_pdfs = [
            'BEE_Unit_1_DC_Network_Theorems.pdf',
            'PPS_Unit_1_Algorithms_Flowcharts.pdf',
            'DSA_Unit_1_Linear_Data_Structures.pdf'
        ];
        foreach ($catalog as $br => $sems) {
            if (!isset($branches[$br])) continue;
            foreach ($sems as $sem => $subs) {
                if (empty($subs)) continue;
                $s0 = $subs[0];
                $pdf = ($br === 'CE' || $br === 'EE') ? $sample_pdfs[0] : (($br === 'ME') ? $sample_pdfs[1] : $sample_pdfs[2]);
                $ins_org->execute([
                    $br, $sem, $s0['name'] . ' (' . $s0['code'] . ')',
                    "BEU $br Sem-$sem Solved PYQ Organizer (" . $s0['name'] . ")",
                    '2019-2025', $pdf
                ]);
                $stats['organizers']++;
            }
        }
    }

    // Backfill at least 1 demo YouTube video on any course that currently has 0 videos
    try {
        $no_vid_chaps = $db->query("SELECT c.id AS cid, ch.id AS chid, c.title FROM courses c JOIN chapters ch ON ch.course_id = c.id WHERE NOT EXISTS (SELECT 1 FROM videos v JOIN chapters ch2 ON ch2.id = v.chapter_id WHERE ch2.course_id = c.id) GROUP BY c.id")->fetchAll();
        $fallback_vids = ['https://www.youtube.com/watch?v=MC5_O96Q20M', 'https://www.youtube.com/watch?v=KJgsSFOSQv0', 'https://www.youtube.com/watch?v=RBSGKlAvoiM'];
        $vins = $db->prepare("INSERT INTO videos (chapter_id, title, filename, video_url, is_free_preview) VALUES (?, ?, 'LINKED', ?, 1)");
        foreach ($no_vid_chaps as $idx => $nv) {
            $vins->execute([$nv['chid'], $nv['title'] . ' - Demo Lecture', $fallback_vids[$idx % count($fallback_vids)]]);
        }
    } catch (Exception $e) {}

    return $stats;
}


function get_beu_all_branches_directory(): array {
    return array (
  'CSE' => 'Computer Science Engineering (CSE)',
  'AI' => 'Computer Science Engineering (AI)',
  'CS' => 'Computer Science Engineering (Cyber Security)',
  'DS' => 'Computer Science Engineering (Data Science)',
  'AIML' => 'Computer Science Engineering (AI & ML)',
  'IOT' => 'Computer Science Engineering (IoT)',
  'IOTCS' => 'IoT & Cyber Security including Block Chain Technology',
  'NET' => 'Computer Science Engineering (Networks)',
  'IT' => 'Information Technology (IT)',
  '3DAG' => '3-D Animation & Graphics',
  'MC' => 'Mathematics & Computing',
  'EE' => 'Electrical Engineering (EE)',
  'EEE' => 'Electrical & Electronics Engineering (EEE)',
  'ECE' => 'Electronics & Communication Engineering (ECE)',
  'ACT' => 'Electronics & Communication Engineering (Advance Communication Technology)',
  'VLSI' => 'Electronics Engineering (VLSI Design & Technology)',
  'EIE' => 'Electronics & Instrumentation Engineering',
  'ME' => 'Mechanical Engineering (ME)',
  'MSME' => 'Mechanical & Smart Manufacturing Engineering',
  'RA' => 'Robotics & Automation',
  'CE' => 'Civil Engineering (CE)',
  'CECA' => 'Civil Engineering with Computer Applications',
  'PE' => 'Petrochemical Engineering',
  'CHLT' => 'Chemical Engineering (Leather Technology)',
  'CHPP' => 'Chemical Engineering (Plastic & Polymer)',
  'WM' => 'Waste Management',
  'AE' => 'Aeronautical Engineering',
  'BRE' => 'Biomedical & Robotics Engineering',
  'MTE' => 'Mechatronics Engineering',
  'MIN' => 'Mining Engineering',
  'CHE' => 'Chemical Engineering',
  'FTS' => 'Fire Technology & Safety',
  'FPP' => 'Food Processing & Preservation',
  'FTM' => 'Food Technology & Management',
);
}

function get_beu_drive_syllabus_links(): array {
    $links = array (
  '1st' => 
  array (
    '2018-2023' => 
    array (
      'CE' => 'https://drive.google.com/file/d/1iRWghHRyCP6WPZ3Xoc0DdScIytir3xRn/preview',
      'CSE' => 'https://drive.google.com/file/d/1EHpLPUo0_7086gFmk2WRZv2fMw93Jcdb/preview',
      'EE' => 'https://drive.google.com/file/d/1BtS61CEIOidszDe5FLBVQUake_8RQZlK/preview',
      'ECE' => 'https://drive.google.com/file/d/1t57gqcXtYajz6p5q6FXtcBVPb-mUgX1m/preview',
      'ME' => 'https://drive.google.com/file/d/1gyWaJKhhcZNmSF9WlWfqRXfnTeA87hvY/preview',
    ),
    '2024-2028' => 
    array (
      'CE' => 'https://drive.google.com/file/d/14NN8F3swGfjkbsOGurURSkiE-hsR2j-o/preview',
      'CECA' => 'https://drive.google.com/file/d/1-Cfb84lO8dRtFGo1gt3cnQYL_TTBxAul/preview',
      'CSE' => 'https://drive.google.com/file/d/1Zp-UAEgj72UstczPS_wSIBtlPU48USal/preview',
      'IOT' => 'https://drive.google.com/file/d/1TldGBNBWl1hfn7faKNgBK12BjDjXV7hE/preview',
      'EE' => 'https://drive.google.com/file/d/1dZCtmM7w3H9dRpsWMlDhhJZNvFOiA1up/preview',
      'ECE' => 'https://drive.google.com/file/d/14cLD5aiYQp_2U3qKN16pa7U4fowBMg3J/preview',
      'ME' => 'https://drive.google.com/file/d/1mjC8PqyEFIc1_27QQxtAb3V1i3ota7y_/preview',
      'AI' => 'https://drive.google.com/file/d/10jbUuttq5qN0Tv7LTkk4dWCrZGgbUZ10/preview',
      'EEE' => 'https://drive.google.com/file/d/1ln6j3gvoi1NlDzsIcNIJqX_j3Vntt6og/preview',
    ),
    '2026-2030' => 
    array (
      'CSE' => 'https://drive.google.com/file/d/1v18YYmZ5bTUaYQgzIb_tEwlzVQjKLL11/preview',
      'AI' => 'https://drive.google.com/file/d/1v18YYmZ5bTUaYQgzIb_tEwlzVQjKLL11/preview',
      'CS' => 'https://drive.google.com/file/d/1v18YYmZ5bTUaYQgzIb_tEwlzVQjKLL11/preview',
      'DS' => 'https://drive.google.com/file/d/1v18YYmZ5bTUaYQgzIb_tEwlzVQjKLL11/preview',
      'AIML' => 'https://drive.google.com/file/d/1v18YYmZ5bTUaYQgzIb_tEwlzVQjKLL11/preview',
      'IOT' => 'https://drive.google.com/file/d/1v18YYmZ5bTUaYQgzIb_tEwlzVQjKLL11/preview',
      'IOTCS' => 'https://drive.google.com/file/d/1v18YYmZ5bTUaYQgzIb_tEwlzVQjKLL11/preview',
      'NET' => 'https://drive.google.com/file/d/1v18YYmZ5bTUaYQgzIb_tEwlzVQjKLL11/preview',
      'IT' => 'https://drive.google.com/file/d/1v18YYmZ5bTUaYQgzIb_tEwlzVQjKLL11/preview',
      '3DAG' => 'https://drive.google.com/file/d/1v18YYmZ5bTUaYQgzIb_tEwlzVQjKLL11/preview',
      'MC' => 'https://drive.google.com/file/d/1v18YYmZ5bTUaYQgzIb_tEwlzVQjKLL11/preview',
      'EE' => 'https://drive.google.com/file/d/1LBQiy0HuJj6ZEEtx82uZXz5tUKRAe2Pp/preview',
      'EEE' => 'https://drive.google.com/file/d/1LBQiy0HuJj6ZEEtx82uZXz5tUKRAe2Pp/preview',
      'ECE' => 'https://drive.google.com/file/d/1LBQiy0HuJj6ZEEtx82uZXz5tUKRAe2Pp/preview',
      'ACT' => 'https://drive.google.com/file/d/1LBQiy0HuJj6ZEEtx82uZXz5tUKRAe2Pp/preview',
      'VLSI' => 'https://drive.google.com/file/d/1LBQiy0HuJj6ZEEtx82uZXz5tUKRAe2Pp/preview',
      'EIE' => 'https://drive.google.com/file/d/1LBQiy0HuJj6ZEEtx82uZXz5tUKRAe2Pp/preview',
      'ME' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'MSME' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'RA' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'CE' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'CECA' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'PE' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'CHLT' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'CHPP' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'WM' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'AE' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'BRE' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'MTE' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'MIN' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'CHE' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'FTS' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'FPP' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
      'FTM' => 'https://drive.google.com/file/d/1_i3PFbBhv4meQ_fjhIVbrr_RGxJpIUtX/preview',
    ),
  ),
  '2nd' => 
  array (
    '2018-2023' => 
    array (
      'CE' => 'https://drive.google.com/file/d/1jW97lTtufHT26vkRP6KISUiKWSYe6F3o/preview',
      'CSE' => 'https://drive.google.com/file/d/16JynS8hA5JtsSlIc3-HBUPqI9o1F2ziN/preview',
      'EE' => 'https://drive.google.com/file/d/1CrAHd-0bwzESjiLtb-AQwOeKtopyiJm9/preview',
      'ECE' => 'https://drive.google.com/file/d/1eJQJy3I853QoqfNzOT5XFUgncJKxbnv6/preview',
      'ME' => 'https://drive.google.com/file/d/1xwhvlJIQJRCqKLCPTKeOOdjzkUgr8S5U/preview',
    ),
    '2024-2028' => 
    array (
      'CE' => 'https://drive.google.com/file/d/1ZkNFpkEOTMNInIv4ghkzbs2zbuzCzTqY/preview',
      'CECA' => 'https://drive.google.com/file/d/1TATbnKe4bf4JEMDGC5BjJ_TG8TdMgsj8/preview',
      'CSE' => 'https://drive.google.com/file/d/15Y2Vsq8xe3Cl2Sc4BcXtL4XQMsqwKIFh/preview',
      'IOT' => 'https://drive.google.com/file/d/1iRpJ1SB_KyGgn84MqLZMutHnCHNTsYWk/preview',
      'EE' => 'https://drive.google.com/file/d/1wgmEj8RSBWleYUZ1JjzD7tICuiQgJEDW/preview',
      'ECE' => 'https://drive.google.com/file/d/1THqchJygHP7BVVQjj-kf4YmMHBrjfA_x/preview',
      'ME' => 'https://drive.google.com/file/d/1m_OdT4lGAZxSXuQUwwk_xvxHagzdrZR7/preview',
      'AI' => 'https://drive.google.com/file/d/10jbUuttq5qN0Tv7LTkk4dWCrZGgbUZ10/preview',
      'EEE' => 'https://drive.google.com/file/d/1bITJj9vnRPaB3SZjvzzuT1RwWXxuQDoE/preview',
    ),
  ),
  '3rd' => 
  array (
    '2018-2023' => 
    array (
      'CE' => 'https://drive.google.com/file/d/1IS4EV9JvOfoLW3cYRW7U-qBkXyRAvFlD/preview',
      'CSE' => 'https://drive.google.com/file/d/1ZlU22NFGirTuV01jKYiG9zdSU_IO29-t/preview',
      'EE' => 'https://drive.google.com/file/d/1D2gAZlW299s9f60wcdicGSZK7DpZVXkc/preview',
      'ECE' => 'https://drive.google.com/file/d/1auOpeh5UX4E23rnxIQo1K9TdFrqSXrm0/preview',
      'ME' => 'https://drive.google.com/file/d/1XE_l1tfHGZHMDIxU6KNlcjlqiKxKN-ZW/preview',
    ),
    '2024-2028' => 
    array (
      'CE' => 'https://drive.google.com/file/d/1ZVvgt57PZxEjMz-9JG_d-98uOQ-wD0DK/preview',
      'CECA' => 'https://drive.google.com/file/d/13y_SZNeQHPYssRGGGcblMfw0gKJH6VKi/preview',
      'CSE' => 'https://drive.google.com/file/d/18tjQnI2qGtbSzRWEp08KqKY4gDvE25em/preview',
      'IOT' => 'https://drive.google.com/file/d/1DyoqlnntdtG-RA0ET1wH4FrR-DOB3mtF/preview',
      'EE' => 'https://drive.google.com/file/d/1nKpL1rXXa7EGJqbvDkmEem1uh74QWjOU/preview',
      'ECE' => 'https://drive.google.com/file/d/1kWy1_zhggLM9U4jrkTzGWNdLcE-4QXMr/preview',
      'ME' => 'https://drive.google.com/file/d/1UFZLtpjIdwiyE9b6BNWfvStfHQztmr1a/preview',
      'AI' => 'https://drive.google.com/file/d/1FK1TstNUQxdTNUNr7Hf4pWq_rBuCg5wr/preview',
      'EEE' => 'https://drive.google.com/file/d/18IodWCERPmSl0w1JvD38IuOBy0ec18sw/preview',
    ),
  ),
  '4th' => 
  array (
    '2018-2023' => 
    array (
      'CE' => 'https://drive.google.com/file/d/17w5zTFNaWUOg7S_vUrqW_AxtMyf7bPdU/preview',
      'CSE' => 'https://drive.google.com/file/d/1ODCj6Omx6dUuHR-Cmwh4iu37TaMQyTLn/preview',
      'EE' => 'https://drive.google.com/file/d/1G-cJOckwjZRoaDz0Nnw-CphpqBcZztA7/preview',
      'ECE' => 'https://drive.google.com/file/d/1nkfp0xRno6_ybJSWqZ6_ryiwI4aNsjXh/preview',
      'ME' => 'https://drive.google.com/file/d/1LoOVU0xZ9kkANCFNMmZbsWhgquoDbPgW/preview',
    ),
    '2024-2028' => 
    array (
      'CE' => 'https://drive.google.com/file/d/1AOACuILpQMndXZupNww7GZPwfQjBBRxO/preview',
      'CECA' => 'https://drive.google.com/file/d/1YreInxuoPhNd29f3gBJeRKtO5_zAK-vB/preview',
      'CSE' => '',
      'CS' => 'https://drive.google.com/file/d/1OuA5RGlT16CQRU-DEnDzIDYHoQY7lmFB/preview',
      'EE' => 'https://drive.google.com/file/d/1BCJ8zrbXmVMS69iAWu7wncgcpxWsqZHy/preview',
      'ECE' => '',
      'ME' => '',
      'EEE' => 'https://drive.google.com/file/d/1yu4YGubPYEGud6TL0wPyNaHKMz12BFzo/preview',
    ),
  ),
  '5th' => 
  array (
    '2018-2023' => 
    array (
      'CE' => 'https://drive.google.com/file/d/1tGXDItZ5g-AsnsXN0KmMifbA36vgxA0C/preview',
      'CSE' => 'https://drive.google.com/file/d/1SZdAT8a1vrIfrMPYjl0Q-0cc3hBba3z3/preview',
      'EE' => 'https://drive.google.com/file/d/1hvmVpLY3fwqfKPCBktk78Jdb1JJnfOL2/preview',
      'ECE' => 'https://drive.google.com/file/d/1dJV_E7tPdhmmA7IutIDeaDMz3rxYb9XR/preview',
      'ME' => 'https://drive.google.com/file/d/1FW1-YDLvthfdG52szzsLzTIU9DOI03bc/preview',
    ),
    '2024-2028' => 
    array (
      'CE' => 'https://drive.google.com/file/d/1zplxNkclO9vL0hqaR_VoeD2gpMrzzFHi/preview',
      'CSE' => 'https://drive.google.com/file/d/1rHe9jjmyQnJTPiedYeQIGFTRHRBY9L5v/preview',
      'IOT' => 'https://drive.google.com/file/d/1QHN-vWd0q6IG8FqYMU2-0t_PYmvjK7B5/preview',
      'CECA' => 'https://drive.google.com/file/d/1MDutfNnAH4q--uWtvm9pAccqenLh1rib/preview',
      'EE' => 'https://drive.google.com/file/d/1-xBDdIrwWc_wz71toL_zbGSnxKbXOfE0/preview',
      'ECE' => 'https://drive.google.com/file/d/1MHmOfqd7MgTA6qw2qCFLUkBpau_iXk90/preview',
      'ME' => 'https://drive.google.com/file/d/1aBKZP3P9Ttni0RPa-HWK6yi1vND1_KlL/preview',
      'EEE' => 'https://drive.google.com/file/d/1gMpqxR1k5W9FxumGN94-yJ196XtXp3N1/preview',
    ),
  ),
  '6th' => 
  array (
    '2018-2023' => 
    array (
      'CE' => 'https://drive.google.com/file/d/1MxzSoTSdMgCvgCPiDFsDjVuu4QaJCQge/preview',
      'CSE' => 'https://drive.google.com/file/d/1ckXxGY5kdHmxlAIGsq-NfDskA4Mj_xQj/preview',
      'EE' => 'https://drive.google.com/file/d/1obhgEQmyRzDg1XPG7Gc6u5SyMugXN9bn/preview',
      'ECE' => 'https://drive.google.com/file/d/1reUmWqura-4UnEx7tpjv6wANADxvW_lc/preview',
      'ME' => 'https://drive.google.com/file/d/19UDBkvdYqgMqRzV_Fgre8vq8utOapy2q/preview',
    ),
    '2024-2028' => 
    array (
      'CE' => '',
      'CECA' => 'https://drive.google.com/file/d/1COtOYqc5lxyWkB_CHlBGa0HsqC318qb_/preview',
      'CSE' => 'https://drive.google.com/file/d/1ckXxGY5kdHmxlAIGsq-NfDskA4Mj_xQj/preview',
      'EE' => 'https://drive.google.com/file/d/1obhgEQmyRzDg1XPG7Gc6u5SyMugXN9bn/preview',
      'ECE' => 'https://drive.google.com/file/d/1reUmWqura-4UnEx7tpjv6wANADxvW_lc/preview',
      'ME' => 'https://drive.google.com/file/d/1QCpGOtY_LtwM8ZAnwQLStXTYc6q53tCc/preview',
      'EEE' => 'https://drive.google.com/file/d/1JLMI0iZj1VmuLWGb8AeSEPH3WS-5w2cg/preview',
    ),
  ),
  '7th' => 
  array (
    '2018-2023' => 
    array (
      'CE' => 'https://drive.google.com/file/d/1Qy64E3CCdfhQvD8PaihwPDFVz2FwDqGr/preview',
      'CSE' => 'https://drive.google.com/file/d/1uW4HVIaLErhWIyj36Lday4JMH1ZfuLEp/preview',
      'EE' => 'https://drive.google.com/file/d/1ey1jhsveL-eO0gc0FgwlNs7U05qRQHp5/preview',
      'ECE' => 'https://drive.google.com/file/d/1aDSSzOz8kWsmO0oJV7Z5CZ2lnCXReEqq/preview',
      'ME' => 'https://drive.google.com/file/d/1kMv43ZFJMctH_iRYbI230GCNN4UkZYud/preview',
    ),
    '2024-2028' => 
    array (
      'CE' => '',
      'CECA' => 'https://drive.google.com/file/d/1tbG3IzwCMH4hPWRN94Wl8y2cT93IwN0n/preview',
      'CSE' => 'https://drive.google.com/file/d/1uW4HVIaLErhWIyj36Lday4JMH1ZfuLEp/preview',
      'EE' => 'https://drive.google.com/file/d/1ey1jhsveL-eO0gc0FgwlNs7U05qRQHp5/preview',
      'ECE' => 'https://drive.google.com/file/d/1aDSSzOz8kWsmO0oJV7Z5CZ2lnCXReEqq/preview',
      'ME' => 'https://drive.google.com/file/d/11YjrIW6xbq2fP4RMOIDfYjs6IWj5egYN/preview',
      'EEE' => 'https://drive.google.com/file/d/1DRdr-0sIwWWGZrHpjvwX-RZnNkpwHqBY/preview',
    ),
  ),
  '8th' => 
  array (
    '2018-2023' => 
    array (
      'EE' => 'https://drive.google.com/file/d/1BwL_f3KCmWzuEulEth3G3hQw5sxLvBOy/preview',
      'ME' => 'https://drive.google.com/file/d/1PPkfTohITDMkIFNuw836gSOSUjCFtt3n/preview',
      'CE' => 'https://drive.google.com/file/d/1DV6rPVbPYfuPehfUlg6sKlaw-VkcwEuq/preview',
    ),
    '2024-2028' => 
    array (
      'EE' => 'https://drive.google.com/file/d/1BwL_f3KCmWzuEulEth3G3hQw5sxLvBOy/preview',
      'CECA' => 'https://drive.google.com/file/d/1zab7wtuO15gQ0GOgxlI3pUp3k3qV1aLS/preview',
      'ME' => 'https://drive.google.com/file/d/17kkis9xvs3GVZP9ZODKwTrwhC0c8ES56/preview',
      'CE' => '',
      'EEE' => 'https://drive.google.com/file/d/1XgV-odcAmj6gy74t4w8O-6W6O8wNor5C/preview',
    ),
  ),
);
    if (function_exists('get_beu_extended_curriculum')) {
        $ext = get_beu_extended_curriculum();
        if (!empty($ext['pdf_2026_1st'])) {
            $links['1st']['2026-2030'] = $ext['pdf_2026_1st'];
        }
    }
    return $links;
}

function generate_valid_pdf_bytes(string $title, array $lines): string {
    $clean = fn(string $s): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], preg_replace('/[^\x20-\x7E]/', ' ', $s));
    $stream_lines = ["BT", "/F1 16 Tf", "50 770 Td", "(" . $clean($title) . ") Tj", "/F1 10 Tf", "0 -22 Td", "(Bihar Engineering University - Official Study Resource) Tj", "0 -24 Td", "/F1 11 Tf"];
    foreach (array_slice($lines, 0, 28) as $line) {
        $wrapped = explode("\n", wordwrap((string)$line, 78, "\n", true));
        foreach ($wrapped as $wl) {
            $stream_lines[] = "(" . $clean($wl) . ") Tj";
            $stream_lines[] = "0 -16 Td";
        }
    }
    $stream_lines[] = "ET";
    $stream = implode("\n", $stream_lines);

    $objs = [
        1 => "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
        2 => "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
        3 => "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
        4 => "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream\nendobj\n",
        5 => "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n"
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objs as $i => $obj) {
        $offsets[$i] = strlen($pdf);
        $pdf .= $obj;
    }
    $xref_pos = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
    for ($i = 1; $i <= count($objs); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref_pos . "\n%%EOF\n";
    return $pdf;
}

function ensure_real_sample_pdfs(): int {
    $updated = 0;
    $root = __DIR__ . '/../uploads';
    $docs = [
        $root . '/notes/BEE_Unit_1_DC_Network_Theorems.pdf' => ['BEE Unit 1: DC Network Theorems (100101)', [
            '1. Kirchhoff Laws: KCL (sum of currents at node = 0) & KVL (sum of voltages in closed loop = 0).',
            '2. Superposition Theorem: For linear bilateral circuits, response equals sum of independent source responses.',
            '3. Thevenin Theorem: Any two-terminal linear network simplifies to Vth in series with Rth.',
            '4. Norton Theorem: Equivalent current source In = Vth / Rth in parallel with Rn = Rth.',
            '5. Maximum Power Transfer: Occurs when Load Resistance RL = Rth; max efficiency = 50 percent.',
            'BEU Exam Tip: Always draw neat circuit diagrams with loop current directions for full 14 marks.'
        ]],
        $root . '/notes/BEE_Unit_2_AC_Circuits.pdf' => ['BEE Unit 2: Single-Phase & 3-Phase AC Circuits', [
            '1. Sinusoidal Waveform: Vrms = Vm / sqrt(2) = 0.707 Vm, Form Factor = 1.11.',
            '2. Series RLC Impedance: Z = R + j(XL - Xc), Resonance at XL = Xc, fr = 1 / (2*pi*sqrt(LC)).',
            '3. Power Triangle: Active P = VI cos(phi), Reactive Q = VI sin(phi), Apparent S = VI.',
            '4. 3-Phase Star Connection: VL = sqrt(3) Vph, IL = Iph; Delta Connection: VL = Vph, IL = sqrt(3) Iph.'
        ]],
        $root . '/notes/PPS_Unit_1_Algorithms_Flowcharts.pdf' => ['PPS (100201) Unit 1: Algorithms & Flowcharts', [
            '1. Algorithm: Finite step-by-step well-defined procedure to solve a computational problem.',
            '2. Flowchart Symbols: Oval (Start/Stop), Parallelogram (Input/Output), Rectangle (Process), Diamond (Decision).',
            '3. C Compilation Pipeline: Preprocessing -> Compilation -> Assembly -> Linking.',
            '4. Primitive Data Types: int (4B), float (4B), double (8B), char (1B).'
        ]],
        $root . '/notes/PPS_Unit_2_Control_Statements.pdf' => ['PPS Unit 2: Decision & Loop Control in C', [
            '1. Decision Making: if, if-else, else-if ladder, switch-case (works on int/char constants).',
            '2. Loops: for (known count), while (entry-controlled), do-while (executes at least once).',
            '3. Jump Statements: break exits loop/switch; continue skips current iteration.'
        ]],
        $root . '/notes/PPS_Unit_3_Arrays_and_Strings.pdf' => ['PPS Unit 3: Arrays, Strings & Sorting in C', [
            '1. 1D & 2D Arrays: Contiguous zero-indexed memory storage; arr[i] equals *(arr + i).',
            '2. Linear vs Binary Search: Binary search requires sorted array and runs in O(log n) time.',
            '3. Strings: Null-terminated char arrays; standard string.h functions strlen, strcpy, strcmp.'
        ]],
        $root . '/notes/DSA_Unit_1_Linear_Data_Structures.pdf' => ['DSA (105301) Unit 1: Stacks, Queues & Linked Lists', [
            '1. Complexity Notation: Big-O (upper bound), Omega (lower bound), Theta (tight bound).',
            '2. Stack (LIFO): push(), pop(), peek() in O(1); applications: Infix-to-Postfix, Recursion.',
            '3. Queue (FIFO): Circular Queue avoids false overflow; Deque allows both-end operations.',
            '4. Linked List: Dynamic nodes (data + next pointer); O(1) insertion at head.'
        ]],
        $root . '/notes/DSA_Unit_2_Trees_and_Graphs.pdf' => ['DSA Unit 2: Trees, BST, AVL & Graph Algorithms', [
            '1. Tree Traversals: Preorder (NLR), Inorder (LNR - sorted for BST), Postorder (LRN).',
            '2. AVL Tree: Self-balancing BST where Balance Factor = height(L) - height(R) is -1, 0, or +1.',
            '3. Graph Traversals: BFS uses Queue (shortest unweighted path); DFS uses Stack/Recursion.',
            '4. MST & Shortest Path: Kruskal/Prim for Minimum Spanning Tree; Dijkstra for single-source shortest path.'
        ]],
        $root . '/assignments/Basic_Electrical_Engineering_(BEE)_Assignment_1.pdf' => ['BEU Assignment 1: Basic Electrical Engineering', [
            'Q1. State and prove Thevenin Theorem with a neat DC bridge example (7 Marks).',
            'Q2. Derive condition for resonance in series RLC circuit and define Q-factor (7 Marks).',
            'Q3. A 3-phase star-connected load draws 15 A from 400 V supply at 0.8 pf lag. Find total power.'
        ]],
        $root . '/assignments/Programming_for_Problem_Solving_(PPS)_Assignment_1.pdf' => ['BEU Assignment 1: C Programming (PPS)', [
            'Q1. Draw a flowchart and write a C program to check Armstrong and Prime numbers (7 Marks).',
            'Q2. Write a recursive C function for Fibonacci series and Tower of Hanoi (7 Marks).'
        ]]
    ];

    foreach ($docs as $path => [$title, $lines]) {
        if (!file_exists(dirname($path))) {
            @mkdir(dirname($path), 0775, true);
        }
        $raw = file_exists($path) ? @file_get_contents($path) : '';
        if ((strlen((string)$raw) < 450 || strpos((string)$raw, '%%EOF') === false) && is_writable(dirname($path))) {
            if (@file_put_contents($path, generate_valid_pdf_bytes($title, $lines)) !== false) {
                $updated++;
            }
        }
    }
    return $updated;
}

function ensure_beu_library_schema(PDO $db): void {
    static $checked = false;
    if ($checked || !empty($_SESSION['beu_lib_schema_v7'])) return;
    $checked = true;
    $flag = sys_get_temp_dir() . '/beu_lib_schema_v7_' . md5(DB_TYPE . '|' . DB_HOST . '|' . DB_NAME) . '.done';
    if (file_exists($flag)) {
        $_SESSION['beu_lib_schema_v7'] = 1;
        return;
    }
    try {
        $db->exec("ALTER TABLE organizers_db ADD COLUMN doc_category VARCHAR(32) NOT NULL DEFAULT 'organizer'");
    } catch (Throwable $e) {}
    try {
        $db->exec("ALTER TABLE organizers_db ADD COLUMN description TEXT");
    } catch (Throwable $e) {}
    try {
        $db->exec("ALTER TABLE notes ADD COLUMN doc_category VARCHAR(32) NOT NULL DEFAULT 'notes'");
    } catch (Throwable $e) {}
    try {
        $db->exec("ALTER TABLE notes ADD COLUMN description TEXT");
    } catch (Throwable $e) {}
    try {
        $needs_clean = $db->query("
            SELECT 1 FROM organizers_db
            WHERE LOWER(title) LIKE '%agricultural university%'
               OR LOWER(title) LIKE '%bca download%'
               OR file_url LIKE '%12zB8EIUT2sNVGJiHiSYAgkGX5Nv7dGb-%'
               OR (doc_category = 'organizer' AND LOWER(title) LIKE '%lecture notes%')
            LIMIT 1
        ")->fetchColumn();
        if ($needs_clean && is_file(__DIR__ . '/beu_auto_importer.php')) {
            require_once __DIR__ . '/beu_auto_importer.php';
            if (function_exists('reclassify_existing_library_items')) {
                reclassify_existing_library_items($db, false);
            }
        }
    } catch (Throwable $e) {}
    @file_put_contents($flag, 'ok');
    $_SESSION['beu_lib_schema_v7'] = 1;
}
?>

<?php
// /common/beu_syllabus_extended.php
// Verified 3-Era BEU/AKU Curriculum (2018-2023 Old AKU, 2022-2026 Mid Revised, 2024-2030 Latest NEP) + 29 Branch Prefixes

function get_beu_extended_curriculum(): array {
    return array (
  'branch_code_prefixes' => 
  array (
    100 => 'Common / General Engineering & Open Electives',
    101 => 'Civil Engineering (CE)',
    102 => 'Mechanical Engineering (ME)',
    103 => 'Electrical Engineering (EE)',
    104 => 'Electronics & Communication Engineering (ECE)',
    105 => 'Computer Science & Engineering (CSE)',
    106 => 'Information Technology (IT)',
    107 => 'Chemical Technology (Leather Technology)',
    110 => 'Electrical & Electronics Engineering (EEE)',
    111 => 'Electronics & Instrumentation Engineering',
    112 => 'Fire Technology & Safety',
    113 => 'Mining Engineering',
    114 => 'Chemical Engineering',
    115 => 'Food Processing & Preservation',
    116 => 'Aeronautical Engineering',
    117 => 'Biomedical & Robotic Engineering',
    118 => '3D Animation & Graphics',
    119 => 'Civil Engineering with Computer Application',
    151 => 'CSE (Artificial Intelligence)',
    152 => 'CSE (Cyber Security)',
    153 => 'CSE (Data Science)',
    154 => 'CSE (IoT & Cyber Security including Blockchain)',
    155 => 'CSE (Internet of Things - IoT)',
    156 => 'CSE (Networks)',
    157 => 'CSE (Artificial Intelligence & Machine Learning)',
    159 => 'Electronics Engineering (VLSI Design & Technology)',
    160 => 'Mechanical & Smart Manufacturing',
    161 => 'Mechatronics Engineering',
    162 => 'Robotics & Automation',
    163 => 'ECE (Advance Communication Technology)',
  ),
  'year_1' => 
  array (
    'description' => 'Common 1st & 2nd Semester (Group A & Group B swap between Sem 1 and Sem 2)',
    'group_a_branches' => 
    array (
      0 => 'CE',
      1 => 'ME',
      2 => 'Mining',
      3 => 'Aeronautical',
      4 => 'Chemical',
      5 => 'Fire Tech',
      6 => 'Biomedical & Robotics',
      7 => '3D Animation',
    ),
    'group_b_branches' => 
    array (
      0 => 'CSE',
      1 => 'CSE (All Specializations)',
      2 => 'IT',
      3 => 'ECE',
      4 => 'EE',
      5 => 'EEE',
      6 => 'VLSI',
      7 => 'ACT',
    ),
    'physics_cycle_subjects' => 
    array (
      0 => 
      array (
        'code_sem1' => '100101',
        'code_sem2' => '100201',
        'name' => 'Basic Electrical Engineering',
      ),
      1 => 
      array (
        'code_sem1' => '100102',
        'code_sem2' => '100202',
        'name' => 'Engineering Graphics & Design',
      ),
      2 => 
      array (
        'code_sem1' => '101101',
        'code_sem2' => '101201',
        'name' => 'Physics (Mechanics & Mechanics of Solids)',
        'branch' => 'CE',
      ),
      3 => 
      array (
        'code_sem1' => '102101',
        'code_sem2' => '102201',
        'name' => 'Physics (Electromagnetism)',
        'branch' => 'ME',
      ),
      4 => 
      array (
        'code_sem1' => '103101',
        'code_sem2' => '103201',
        'name' => 'Physics (Waves and Optics & Intro to Quantum Mechanics)',
        'branch' => 'EE/EEE',
      ),
      5 => 
      array (
        'code_sem1' => '104101',
        'code_sem2' => '104201',
        'name' => 'Physics (Semiconductor Physics & Waves)',
        'branch' => 'ECE',
      ),
      6 => 
      array (
        'code_sem1' => '105101',
        'code_sem2' => '105201',
        'name' => 'Physics (Semiconductor Physics)',
        'branch' => 'CSE/IT',
      ),
    ),
    'chemistry_cycle_subjects' => 
    array (
      0 => 
      array (
        'code_sem1' => '100103',
        'code_sem2' => '100203',
        'name' => 'Engineering Chemistry',
      ),
      1 => 
      array (
        'code_sem1' => '100104',
        'code_sem2' => '100204',
        'name' => 'Programming for Problem Solving (C)',
      ),
      2 => 
      array (
        'code_sem1' => '100105',
        'code_sem2' => '100205',
        'name' => 'Workshop Manufacturing Practices',
      ),
      3 => 
      array (
        'code_sem1' => '100106',
        'code_sem2' => '100206',
        'name' => 'English (Communication)',
      ),
    ),
    'mathematics_year_1' => 
    array (
      0 => 
      array (
        'code' => '101102',
        'sem' => 1,
        'name' => 'Mathematics-I (Calculus, Multivariable Calculus & Linear Algebra)',
        'branch' => 'CE',
      ),
      1 => 
      array (
        'code' => '102102',
        'sem' => 1,
        'name' => 'Mathematics-I (Calculus & Linear Algebra)',
        'branch' => 'ME',
      ),
      2 => 
      array (
        'code' => '103102',
        'sem' => 1,
        'name' => 'Mathematics-I (Calculus & Differential Equations)',
        'branch' => 'EE/ECE',
      ),
      3 => 
      array (
        'code' => '105102',
        'sem' => 1,
        'name' => 'Mathematics-I (Calculus & Linear Algebra)',
        'branch' => 'CSE/IT',
      ),
      4 => 
      array (
        'code' => '101202',
        'sem' => 2,
        'name' => 'Mathematics-II (Differential Equations)',
        'branch' => 'CE',
      ),
      5 => 
      array (
        'code' => '102202',
        'sem' => 2,
        'name' => 'Mathematics-II (ODE & Complex Variables)',
        'branch' => 'ME',
      ),
      6 => 
      array (
        'code' => '103202',
        'sem' => 2,
        'name' => 'Mathematics-II (Linear Algebra, Transform Calculus & Numerical Methods)',
        'branch' => 'EE/ECE',
      ),
      7 => 
      array (
        'code' => '105202',
        'sem' => 2,
        'name' => 'Mathematics-II (Probability and Statistics)',
        'branch' => 'CSE/IT',
      ),
    ),
    'revised_2025_2026_additions' => 
    array (
      0 => 
      array (
        'code' => '100107',
        'name' => 'Universal Human Values / Essence of Indian Constitution',
      ),
      1 => 
      array (
        'code' => '100207',
        'name' => 'Introduction to Web Design / Indian Knowledge System (Branch Specific)',
      ),
    ),
  ),
  'branches' => 
  array (
    'CSE' => 
    array (
      3 => 
      array (
        0 => 
        array (
          'code' => '100302',
          'name' => 'Analog Electronic Circuits',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '100304',
          'name' => 'Data Structure & Algorithms',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '100313',
          'name' => 'Object Oriented Programming using C++',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '100311',
          'name' => 'Mathematics-III (Differential Calculus)',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '100314',
          'name' => 'Technical Writing',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '105301',
          'name' => 'Digital Electronics',
          'pyq_alias' => '100403',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '105302',
          'name' => 'Data Structure and Algorithms',
          'pyq_alias' => '100304',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        7 => 
        array (
          'code' => '105303',
          'name' => 'Object Oriented Programming using JAVA',
          'pyq_alias' => '105606',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        8 => 
        array (
          'code' => '105304',
          'name' => 'Discrete Mathematics and Graph Theory',
          'pyq_alias' => '100404',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        9 => 
        array (
          'code' => '105305',
          'name' => 'Operating Systems',
          'pyq_alias' => '105403',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        10 => 
        array (
          'code' => '105306',
          'name' => 'Universal Human Values',
          'pyq_alias' => '',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      4 => 
      array (
        0 => 
        array (
          'code' => '100404',
          'name' => 'Discrete Mathematics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '105401',
          'name' => 'Computer Organization & Architecture',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '105402',
          'name' => 'Design & Analysis of Algorithms',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '105403',
          'name' => 'Operating Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '100403',
          'name' => 'Digital Electronics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '100407',
          'name' => 'Human Resource Development and Organizational Behavior',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      5 => 
      array (
        0 => 
        array (
          'code' => '105501',
          'name' => 'Artificial Intelligence',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '105502',
          'name' => 'Database Management Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '105503',
          'name' => 'Formal Language & Automata Theory',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '105504',
          'name' => 'Software Engineering',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '100508',
          'name' => 'Professional Skill Development',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '100512',
          'name' => 'Design Thinking (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
      ),
      6 => 
      array (
        0 => 
        array (
          'code' => '105601',
          'name' => 'Compiler Design',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '100602',
          'name' => 'Computer Networks',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '105602',
          'name' => 'Machine Learning',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '100601',
          'name' => 'Biology for Engineers',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '105604',
          'name' => 'Graph Theory (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        5 => 
        array (
          'code' => '105606',
          'name' => 'Introduction to Java Programming Language (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        6 => 
        array (
          'code' => '105610',
          'name' => 'Soft Computing (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        7 => 
        array (
          'code' => '105611',
          'name' => 'Distributed Database (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        8 => 
        array (
          'code' => '105612',
          'name' => 'Advanced Data Structures and Algorithms (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        9 => 
        array (
          'code' => '105613',
          'name' => 'Advance Java Programming Language (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        10 => 
        array (
          'code' => '105614',
          'name' => 'Web and Internet Technology (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        11 => 
        array (
          'code' => '105615',
          'name' => 'Multimedia Technology and its Applications (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        12 => 
        array (
          'code' => '105616',
          'name' => 'Cryptography and Network Security (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        13 => 
        array (
          'code' => '105617',
          'name' => 'Mobile and Wireless Computing (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        14 => 
        array (
          'code' => '100610',
          'name' => 'Computer Graphics (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
      ),
      7 => 
      array (
        0 => 
        array (
          'code' => '105701',
          'name' => 'Data Science',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '105705',
          'name' => 'Internet of Things (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        2 => 
        array (
          'code' => '105707',
          'name' => 'E-Commerce and ERP (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        3 => 
        array (
          'code' => '105710',
          'name' => 'History of Science and Technology in India (Open Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        4 => 
        array (
          'code' => '105713',
          'name' => 'Cyber Security (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        5 => 
        array (
          'code' => '105714',
          'name' => 'Virtual Reality (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        6 => 
        array (
          'code' => '105718',
          'name' => 'Human Computer Interaction (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        7 => 
        array (
          'code' => '100708',
          'name' => 'Biology for Engineers',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        8 => 
        array (
          'code' => '100713',
          'name' => 'Soft Skills and Interpersonal Communication',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        9 => 
        array (
          'code' => '100714',
          'name' => 'Human Resource Development and Organizational Behavior',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        10 => 
        array (
          'code' => '100715',
          'name' => 'Cyber Law and Ethics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      8 => 
      array (
        0 => 
        array (
          'code' => '105801',
          'name' => 'Data Mining',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '105804',
          'name' => 'Genetic Algorithm',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '105811',
          'name' => 'Real Time Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '105812',
          'name' => 'Block Chain',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '105813',
          'name' => 'Optimization Techniques',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '105816',
          'name' => 'Embedded Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '105818',
          'name' => 'High Performance Computing',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        7 => 
        array (
          'code' => '105819',
          'name' => 'Ad-hoc and Sensor Networks',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        8 => 
        array (
          'code' => '100813',
          'name' => 'Big Data Analytics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        9 => 
        array (
          'code' => '100814',
          'name' => 'Internet of Things',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        10 => 
        array (
          'code' => '100815',
          'name' => 'Digital Image Processing',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        11 => 
        array (
          'code' => '100816',
          'name' => 'Bitcoin and Crypto Currencies',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        12 => 
        array (
          'code' => '100817',
          'name' => 'Cloud Computing',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
    ),
    'CE' => 
    array (
      3 => 
      array (
        0 => 
        array (
          'code' => '100301',
          'name' => 'Biology for Engineers',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '100312',
          'name' => 'Mathematics-III (PDE, Probability and Statistics)',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '101302',
          'name' => 'Basic Electronics',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '101303',
          'name' => 'Computer Aided Civil Engineering Drawing',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '101304',
          'name' => 'Engineering Mechanics',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '101305',
          'name' => 'Humanities-I (Effective Technical Communication)',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '101306',
          'name' => 'Introduction to Civil Engineering',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        7 => 
        array (
          'code' => '101308',
          'name' => 'Surveying & Geomatics',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        8 => 
        array (
          'code' => '101301',
          'name' => 'Solid Mechanics',
          'pyq_alias' => '101405',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        9 => 
        array (
          'code' => '101302',
          'name' => 'Engineering Mathematics-III (PDE, Prob/Stat)',
          'pyq_alias' => '100312',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        10 => 
        array (
          'code' => '101303',
          'name' => 'Universal Human Values',
          'pyq_alias' => '',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        11 => 
        array (
          'code' => '101304',
          'name' => 'Surveying and Geomatics',
          'pyq_alias' => '101308',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        12 => 
        array (
          'code' => '101305',
          'name' => 'Fluid Mechanics',
          'pyq_alias' => '101404',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        13 => 
        array (
          'code' => '101306',
          'name' => 'Materials, Testing & Evaluation',
          'pyq_alias' => '101406',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      4 => 
      array (
        0 => 
        array (
          'code' => '101401',
          'name' => 'Civil Engineering - Societal & Global Impact',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '101402',
          'name' => 'Disaster Preparedness & Planning',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '101403',
          'name' => 'Engineering Geology',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '101404',
          'name' => 'Introduction to Fluid Mechanics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '101405',
          'name' => 'Introduction to Solid Mechanics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '101406',
          'name' => 'Materials, Testing & Evaluation',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '101407',
          'name' => 'Mechanical Engineering',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        7 => 
        array (
          'code' => '101408',
          'name' => 'Structural Analysis',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      5 => 
      array (
        0 => 
        array (
          'code' => '101501',
          'name' => 'Analysis and Design of Concrete Structure',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '101502',
          'name' => 'Environmental Engineering-I',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '101503',
          'name' => 'Geotechnical Engineering-I',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '101504',
          'name' => 'Hydraulic Engineering',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '101505',
          'name' => 'Hydrology & Water Resources Engineering',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '101506',
          'name' => 'Mechanics of Materials',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '101507',
          'name' => 'Transportation Engineering',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      6 => 
      array (
        0 => 
        array (
          'code' => '101602',
          'name' => 'Construction Engineering & Management',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '101603',
          'name' => 'Design of Steel Structure',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '101604',
          'name' => 'Engineering Economics, Estimation & Costing',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '101605',
          'name' => 'Environmental Engineering-II',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '101606',
          'name' => 'Geotechnical Engineering-II',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '101607',
          'name' => 'Energy Science & Engineering (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        6 => 
        array (
          'code' => '101608',
          'name' => 'Highway Construction and Management (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        7 => 
        array (
          'code' => '101609',
          'name' => 'Construction Productivity (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        8 => 
        array (
          'code' => '101612',
          'name' => 'Design of Hydraulic Structures / Irrigation Engineering (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        9 => 
        array (
          'code' => '101613',
          'name' => 'Water Quality Engineering (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        10 => 
        array (
          'code' => '101617',
          'name' => 'Concrete Materials (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        11 => 
        array (
          'code' => '101619',
          'name' => 'Soil Mechanics-I (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        12 => 
        array (
          'code' => '101622',
          'name' => 'Repairs & Rehabilitation of Structures (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        13 => 
        array (
          'code' => '101623',
          'name' => 'Airport Planning and Design (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
      ),
      7 => 
      array (
        0 => 
        array (
          'code' => '101701',
          'name' => 'Professional Practice, Law & Ethics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '101703',
          'name' => 'Pavement Design',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '101704',
          'name' => 'Building Construction Practice',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '101710',
          'name' => 'Concrete Technology',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '101712',
          'name' => 'Soil Mechanics-II',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '101713',
          'name' => 'Environmental Impact Assessment and Life Cycle Analyses',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '101715',
          'name' => 'Groundwater',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        7 => 
        array (
          'code' => '101720',
          'name' => 'Public Transportation Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        8 => 
        array (
          'code' => '101721',
          'name' => 'Traffic Engineering and Management',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        9 => 
        array (
          'code' => '101722',
          'name' => 'Foundation Engineering',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        10 => 
        array (
          'code' => '101731',
          'name' => 'Environmental Laws and Policy',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        11 => 
        array (
          'code' => '101732',
          'name' => 'Construction Project Planning & Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Practical',
        ),
        12 => 
        array (
          'code' => '101733',
          'name' => 'Rock Mechanics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      8 => 
      array (
        0 => 
        array (
          'code' => '101802',
          'name' => 'Geometric Design of Highways',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '101803',
          'name' => 'Contracts Management',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '101805',
          'name' => 'River Engineering',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '101808',
          'name' => 'Prestressed Concrete',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '101813',
          'name' => 'Pavement Materials',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '101814',
          'name' => 'Construction Cost Analysis',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '101818',
          'name' => 'Railway Engineering',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        7 => 
        array (
          'code' => '101825',
          'name' => 'Rural Water Supply and Onsite Sanitation Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        8 => 
        array (
          'code' => '101827',
          'name' => 'Construction Engineering Materials',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        9 => 
        array (
          'code' => '101828',
          'name' => 'Solid and Hazardous Waste Management',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        10 => 
        array (
          'code' => '101838',
          'name' => 'Economic Policies in India',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
    ),
    'ME' => 
    array (
      3 => 
      array (
        0 => 
        array (
          'code' => '100301',
          'name' => 'Biology for Engineers',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '100303',
          'name' => 'Basic Electronics Engineering',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '100309',
          'name' => 'Engineering Mechanics',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '100312',
          'name' => 'Mathematics-III (PDE, Probability and Statistics)',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '102304',
          'name' => 'Thermodynamics',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '102301',
          'name' => 'Engineering Mechanics',
          'pyq_alias' => '100309',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '102302',
          'name' => 'Material Science and Engineering',
          'pyq_alias' => '102402',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        7 => 
        array (
          'code' => '102303',
          'name' => 'Engineering Mathematics-III (PDE, Prob/Stat)',
          'pyq_alias' => '100312',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        8 => 
        array (
          'code' => '102304',
          'name' => 'Thermodynamics',
          'pyq_alias' => '',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        9 => 
        array (
          'code' => '102305',
          'name' => 'Basic Electronics Engineering',
          'pyq_alias' => '100303',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        10 => 
        array (
          'code' => '102306',
          'name' => 'Universal Human Values',
          'pyq_alias' => '',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      4 => 
      array (
        0 => 
        array (
          'code' => '102401',
          'name' => 'Applied Thermodynamics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '102402',
          'name' => 'Engineering Materials',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '102403',
          'name' => 'Fluid Mechanics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '102404',
          'name' => 'Instrumentation & Control',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '102405',
          'name' => 'Strength of Materials',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      5 => 
      array (
        0 => 
        array (
          'code' => '102501',
          'name' => 'Fluid Machinery',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '102502',
          'name' => 'Heat Transfer',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '102503',
          'name' => 'Kinematics of Machine',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '102504',
          'name' => 'Manufacturing Processes',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '100508',
          'name' => 'Professional Skill Development',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      6 => 
      array (
        0 => 
        array (
          'code' => '102601',
          'name' => 'Design of Machine Elements',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '102602',
          'name' => 'Dynamics of Machinery',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '102603',
          'name' => 'Manufacturing Technology',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '102605',
          'name' => 'Automation in Manufacturing (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        4 => 
        array (
          'code' => '102606',
          'name' => 'Process Planning and Cost Estimation (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        5 => 
        array (
          'code' => '102607',
          'name' => 'Mechatronic Systems (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        6 => 
        array (
          'code' => '102609',
          'name' => 'Composite Materials (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        7 => 
        array (
          'code' => '102610',
          'name' => 'Power Plant Engineering (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        8 => 
        array (
          'code' => '102611',
          'name' => 'Renewable Energy Systems (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        9 => 
        array (
          'code' => '100608',
          'name' => 'Professional Skill Development',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      7 => 
      array (
        0 => 
        array (
          'code' => '102701',
          'name' => 'Internal Combustion Engines',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '102702',
          'name' => 'Refrigeration and Air Conditioning',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '102703',
          'name' => 'Computer Aided Design',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '102705',
          'name' => 'Automobile Engineering',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '102706',
          'name' => 'Operations Research',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      8 => 
      array (
        0 => 
        array (
          'code' => '102801',
          'name' => 'Principles of Management',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '102802',
          'name' => 'Design of Transmission Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '102804',
          'name' => 'Energy Conservation and Management',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '102805',
          'name' => 'Gas Dynamics and Jet Propulsion',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '102807',
          'name' => 'Safety Management',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '102808',
          'name' => 'Non-Conventional Manufacturing',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '100808',
          'name' => 'Total Quality Management',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
    ),
    'EE' => 
    array (
      3 => 
      array (
        0 => 
        array (
          'code' => '100302',
          'name' => 'Analog Electronic Circuits',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '100306',
          'name' => 'Electrical Circuit Analysis',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '100307',
          'name' => 'Electrical Machines-I',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '100308',
          'name' => 'Electromagnetic Fields',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '100310',
          'name' => 'Engineering Mechanics',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '103301',
          'name' => 'Electrical Circuit Analysis',
          'pyq_alias' => '100306',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '103302',
          'name' => 'Analog Electronics',
          'pyq_alias' => '100302',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        7 => 
        array (
          'code' => '103303',
          'name' => 'Electrical Machine-I',
          'pyq_alias' => '100307',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        8 => 
        array (
          'code' => '103304',
          'name' => 'Engineering Mathematics-III (PDE, Prob/Stat)',
          'pyq_alias' => '103403',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        9 => 
        array (
          'code' => '103305',
          'name' => 'Engineering Mechanics',
          'pyq_alias' => '100310',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        10 => 
        array (
          'code' => '103306',
          'name' => 'Universal Human Values',
          'pyq_alias' => '',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      4 => 
      array (
        0 => 
        array (
          'code' => '100403',
          'name' => 'Digital Electronics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '103401',
          'name' => 'Electrical and Electronics Measurement',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '103402',
          'name' => 'Electrical Machines-II',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '103403',
          'name' => 'Mathematics-III (Probability and Statistics)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '103404',
          'name' => 'Signals and Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '100401',
          'name' => 'Biology for Engineers',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      5 => 
      array (
        0 => 
        array (
          'code' => '100502',
          'name' => 'Control Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '100504',
          'name' => 'Microprocessors',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '100506',
          'name' => 'Power Electronics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '100507',
          'name' => 'Power Systems-I (Apparatus and Modelling)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '100508',
          'name' => 'Professional Skill Development',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '103502',
          'name' => 'Wind and Solar Energy Systems (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
        6 => 
        array (
          'code' => '103503',
          'name' => 'Electrical Machine Design (Elective)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Elective',
        ),
      ),
      6 => 
      array (
        0 => 
        array (
          'code' => '103601',
          'name' => 'Power Systems-II (Operation and Control)',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '103605',
          'name' => 'High Voltage Engineering',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '103606',
          'name' => 'Industrial Electrical Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '100611',
          'name' => 'Computer Architecture',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '100612',
          'name' => 'Digital Control Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '100613',
          'name' => 'Electrical Drives',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      7 => 
      array (
        0 => 
        array (
          'code' => '103701',
          'name' => 'Power System Protection',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '103703',
          'name' => 'Digital Signal Processing',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '103708',
          'name' => 'Electronic Devices',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '103712',
          'name' => 'Power Plant Engineering',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '103715',
          'name' => 'Electrical Materials',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      8 => 
      array (
        0 => 
        array (
          'code' => '103801',
          'name' => 'Electrical and Hybrid Vehicles',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '103804',
          'name' => 'Computer Networks',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '103807',
          'name' => 'Strength of Materials',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '100802',
          'name' => 'Control Systems Design',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '100803',
          'name' => 'HVDC Transmission Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '100804',
          'name' => 'Power Quality and FACTS',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
    ),
    'ECE' => 
    array (
      3 => 
      array (
        0 => 
        array (
          'code' => '104301',
          'name' => 'Basic Electronics',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '104302',
          'name' => 'Electrical & Electronic Material',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '104303',
          'name' => 'Mathematics-III',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '104304',
          'name' => 'Network Theory',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '104305',
          'name' => 'Signals and Systems',
          'pyq_alias' => '',
          'era' => 'Old AKU (2018–2023)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '104301',
          'name' => 'Electronic Devices and Circuit Theory',
          'pyq_alias' => '',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '104302',
          'name' => 'Object Oriented Programming',
          'pyq_alias' => '',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        7 => 
        array (
          'code' => '104303',
          'name' => 'Network Theory',
          'pyq_alias' => '',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        8 => 
        array (
          'code' => '104304',
          'name' => 'Signal & System',
          'pyq_alias' => '104305',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        9 => 
        array (
          'code' => '104305',
          'name' => 'Engineering Mathematics-III (PDE, Prob/Stat)',
          'pyq_alias' => '104303',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        10 => 
        array (
          'code' => '104306',
          'name' => 'Universal Human Values',
          'pyq_alias' => '',
          'era' => 'Revised Mid/Latest BEU (2024–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      4 => 
      array (
        0 => 
        array (
          'code' => '104401',
          'name' => 'Analog Circuits',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '104402',
          'name' => 'Analog Communication',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '104403',
          'name' => 'Digital Circuits',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '104404',
          'name' => 'Electromagnetic Theory',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '104405',
          'name' => 'Semiconductor Physics and Devices',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      5 => 
      array (
        0 => 
        array (
          'code' => '104501',
          'name' => 'Computer Networks and Security',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '104502',
          'name' => 'Digital Signal Processing',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '104503',
          'name' => 'Linear Control Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '104504',
          'name' => 'Linear Integrated Circuits and Applications',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '104505',
          'name' => 'Microprocessors and Microcontrollers',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '104506',
          'name' => 'Probability Theory and Stochastic Processes',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      6 => 
      array (
        0 => 
        array (
          'code' => '104601',
          'name' => 'Computer Organization and Architecture',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '104602',
          'name' => 'Digital Communication',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '104604',
          'name' => 'Electronics Instruments and Measurement',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '104606',
          'name' => 'Digital CMOS VLSI Design',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '100601',
          'name' => 'Biology for Engineers',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '100607',
          'name' => 'Introduction to VLSI Design',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '100608',
          'name' => 'Professional Skill Development',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        7 => 
        array (
          'code' => '100614',
          'name' => 'Digital Image & Video Processing',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      7 => 
      array (
        0 => 
        array (
          'code' => '104701',
          'name' => 'Business Analytics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '104702',
          'name' => 'Cost Management of Engineering Projects',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Practical',
        ),
        2 => 
        array (
          'code' => '104703',
          'name' => 'Wireless Communication',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '104705',
          'name' => 'Optical Fiber Communications',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '104709',
          'name' => 'Digital System Design',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '104710',
          'name' => 'VLSI Technology',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '104711',
          'name' => 'Information and Coding Theory',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        7 => 
        array (
          'code' => '100704',
          'name' => 'Electromagnetic Waves',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        8 => 
        array (
          'code' => '100710',
          'name' => 'Antennas and Wave Propagation',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
      8 => 
      array (
        0 => 
        array (
          'code' => '104804',
          'name' => 'Wireless Sensor and Networks',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        1 => 
        array (
          'code' => '104806',
          'name' => 'Analog CMOS VLSI Design',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        2 => 
        array (
          'code' => '104808',
          'name' => 'Machine Learning',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        3 => 
        array (
          'code' => '104809',
          'name' => 'Introduction to MEMS',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        4 => 
        array (
          'code' => '104810',
          'name' => 'Power Electronics',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        5 => 
        array (
          'code' => '104812',
          'name' => 'Transducers and Sensors',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        6 => 
        array (
          'code' => '100811',
          'name' => 'Introduction to Communication Systems',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        7 => 
        array (
          'code' => '100818',
          'name' => 'BioMedical Instrumentation',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
        8 => 
        array (
          'code' => '100819',
          'name' => 'Satellite Communication',
          'pyq_alias' => '',
          'era' => 'All Regulations (2018–2028)',
          'credits' => 4,
          'type' => 'Theory',
        ),
      ),
    ),
  ),
  'pdf_2026_1st' => 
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
);
}

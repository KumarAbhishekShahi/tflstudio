<?php
/* Shared content used by several pages and the API. */

const BANDS = [
    'sparks'    => ['name' => 'Sparks',    'ages' => '6-8',   'classes' => 'Classes 1-3', 'color' => '#ffc53d', 'ink' => '#0f2440'],
    'builders'  => ['name' => 'Builders',  'ages' => '9-11',  'classes' => 'Classes 4-6', 'color' => '#ff5a36', 'ink' => '#ffffff'],
    'inventors' => ['name' => 'Inventors', 'ages' => '12-14', 'classes' => 'Classes 7-9', 'color' => '#6a52d9', 'ink' => '#ffffff'],
];

/* id => [title, band, max score (server cap), one-line description, skill] */
const GAMES = [
    'sink-float'     => ['Sink or Float?',        'sparks',    80,  'Drag each object into the water tank where you think it ends up.', 'Predicting'],
    'pattern-train'  => ['Pattern Train',         'sparks',    60,  'Which carriage comes next? Spot the pattern and finish the train.', 'Patterns'],
    'living-sort'    => ['Alive or Not?',         'sparks',    100, 'Sort ten things into living and non-living as fast as you can.', 'Classifying'],
    'robot-path'     => ['Robot Route',           'builders',  300, 'Write a program of arrows to guide the robot to the star.', 'Sequencing'],
    'teach-ai'       => ['Teach the AI',          'builders',  100, 'Label mangoes as ripe or not, then watch your AI guess new ones.', 'Machine learning'],
    'quiz-builders'  => ['Science Sprint',        'builders',  150, 'Ten quick science questions. Faster answers earn bonus points.', 'Recall'],
    'logic-gates'    => ['Logic Lab',             'inventors', 150, 'Flip the switches so the right lamps light up.', 'Boolean logic'],
    'binary-lock'    => ['Binary Lock',           'inventors', 150, 'Crack each lock by setting the bits to the secret number.', 'Binary numbers'],
    'rocket-launch'  => ['Rocket Range',          'inventors', 300, 'Set the angle and power to land the rocket on the pad.', 'Physics'],
    'quiz-inventors' => ['AI & Science Challenge','inventors', 150, 'Ten questions on science, AI and fairness. Speed earns a bonus.', 'Reasoning'],
];

/* 3D Discovery Labs. id => [title, band, max score (server cap), one-line description, skill, studio zone,
   what the child does at the real bench, kit used in the studio] */
const LABS = [
    'shadow-theatre' => ['Shadow Theatre', 'sparks', 300, 'Grab a torch and make a puppet\'s shadow grow, shrink and jump over a hill.', 'Light and shadow', 'discover',
        'You hold a real torch behind card puppets you cut out yourself, then put on a shadow play for the group.', 'Torches, puppet card, a big cloth screen'],
    'marble-run' => ['Marble Run', 'sparks', 300, 'Stack blocks under a ramp, let the marble go, and ring the bell or jump the gap.', 'Forces and energy', 'discover',
        'You build ramps from wooden blocks and tracks, roll real marbles and measure how far they travel.', 'Wooden blocks, track pieces, glass and steel marbles'],
    'circuit-bench' => ['Circuit Bench', 'builders', 300, 'Wire a battery, bulbs and a switch. See current flow, and find out what a short circuit does.', 'Electric circuits', 'build',
        'You clip real wires onto battery packs, bulbs, buzzers and motors, and take home a light-up card you wired yourself.', 'Battery packs, crocodile leads, bulbs, switches, buzzers'],
    'line-robot' => ['Line Robot', 'builders', 300, 'Give Bolt the robot its if-then rules, then ride along as it follows the track.', 'Sensors and logic', 'build',
        'You build a two-sensor robot from a kit, code its rules in blocks and race it on a floor track.', 'Robot kits with line sensors, block coding, floor tracks'],
    'robot-arm' => ['Robot Arm', 'inventors', 300, 'Drive a three-joint arm by hand, then record a program that sorts cubes on its own.', 'Robotics and automation', 'build',
        'You assemble a servo arm, wire it to a microcontroller and program a pick-and-place routine.', 'Servo arm kits, microcontrollers, 3D-printed grippers'],
    'ai-sorter' => ['AI Sorter', 'inventors', 300, 'Train an AI to sort ripe mangoes, discover why biased data makes it unfair, and fix it.', 'Machine learning and fairness', 'think',
        'You photograph real objects, train a picture classifier on a studio laptop and test it on things it has never seen.', 'Managed laptops, cameras, a conveyor rig'],
];

/* any scoreable activity (Arcade game or 3D lab) */
function game_def(string $id): ?array { return GAMES[$id] ?? LABS[$id] ?? null; }

const PROGRAMMES = [
    ['Discovery Club', 'Rs 3,499', 'per month', 'Two 90-minute sessions a week in groups of up to 12, with levels like karate belts.'],
    ['Holiday camps', 'Rs 6,999', 'per week', 'Five half-days in summer, Diwali and winter breaks, with a project to take home.'],
    ['Weekend workshops', 'Rs 999', 'per session', 'Two-hour themed builds, including parent-and-child sessions.'],
    ['Birthday build party', 'Rs 21,999', 'per party', 'Up to 15 children, 2.5 hours, every guest leaves with something they built.'],
    ['Young Inventors sprint', 'Rs 14,999', 'per child', 'Ten weeks from idea to prototype with mentors and a demo day. Scholarships available.'],
];

/* Roadmap: what we offer now, by December 2026, and through 2027 */
const ROADMAP = [
    'now' => ['label' => 'Live now', 'when' => 'October-November 2026', 'items' => [
        ['Online Discovery Arcade', '10 science, coding and AI games in three age bands, with leaderboards'],
        ['3D Discovery Labs', 'Six hands-on 3D simulations of real studio benches: light, forces, circuits, robots and AI'],
        ['Family accounts', 'Parents register, add child profiles and track a Curiosity Passport'],
        ['Daily Challenge and Why? Wall', 'A new question every day and a wall of children\'s questions'],
        ['School demo bookings', 'Free CT & AI demo periods for the January 2027 pilot'],
        ['Sponsor pledges', 'Founding partners and CSR teams can pledge support'],
    ]],
    'dec' => ['label' => 'By December 2026', 'when' => 'December 2026', 'items' => [
        ['Weekend pop-up workshops', 'Hands-on builds in schools and community halls'],
        ['Winter Camp, 21-31 December', 'Five half-days of robots, circuits and science'],
        ['School Cup, Season 0', 'An online inter-school challenge using the Arcade games'],
        ['Young Inventors applications', 'Children send their ideas for the first cohort'],
        ['Printable Build-at-Home cards', 'Weekly activities families can do together'],
    ]],
    'y27' => ['label' => 'In 2027', 'when' => 'January-December 2027', 'items' => [
        ['January: school pilots', 'Free demo periods and paid pilots in partner schools'],
        ['April: flagship studio opens', 'Discovery Club, summer camps, parties and field trips'],
        ['July: in-school CT & AI programme', 'Our facilitators teach CBSE CT & AI periods in partner schools'],
        ['July and November: Young Inventors cohorts', 'Ten-week sprints ending in a public demo day'],
        ['Through the year: teacher academy', 'CT & AI and tinkering-lab training for teachers'],
    ]],
];

const ENQUIRY_TYPES = [
    'trial'    => 'Free trial session (parent)',
    'club'     => 'Discovery Club or camps (parent)',
    'popup'    => 'Pop-up workshops or winter camp waitlist',
    'party'    => 'Birthday build party',
    'inventor' => 'Young Inventors',
    'school'   => 'School partnership or demo period',
    'teacher'  => 'Teacher training',
    'sponsor'  => 'Sponsor or CSR partnership',
    'govt'     => 'Government or tinkering-lab partnership',
    'investor' => 'Investor',
    'other'    => 'Something else',
];

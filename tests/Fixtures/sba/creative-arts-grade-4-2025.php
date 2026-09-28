<?php

// tests/Fixtures/sba/creative-arts-grade-4-2025.php

/*
 * The KNEC Creative Arts Project SBA, Grade 4, 2025 (docs/knec/tools/2025-grade-4-creative-arts-project.pdf),
 * typed from the document as ToolData, numbers exactly as printed. Task 10's checklist keeps the document's own
 * numbering (skill 5 appears twice), so the checker has one real mistake to find.
 */

$sprintBands = fn (array $bands) => array_map(fn (array $band) => ['level' => $band[0], 'min' => $band[1], 'max' => $band[2], 'descriptor' => $band[3]], $bands);

return [
    'title' => 'Creative Arts Project, School Based Assessment, Grade 4 – 2025',
    'learning_area' => 'Creative Arts',
    'grades' => [4],
    'year' => 2025,
    'tool_type' => 'project',
    'completes_by' => '2025-05-28',
    'total_marks' => 60,
    'level_scale' => 4,
    'pages' => 13,
    'guidelines' => [
        'This assessment consists of three parts: PART I Art and Craft, PART II Music, PART III Physical and Health Education.',
        'Each part contains various tasks that you need to complete. Follow the instructions for each task carefully.',
        'Each task carries 20 marks.',
        'The tasks should be done in class during the term.',
        'The tasks are to be carried out by each learner individually. However, there are steps that may require groupwork.',
        'Read through the scoring rubrics attached in this document with the learners before they begin the assessment so that they understand what will be expected of their final work. [the rubric can be printed, downloaded into learners’ digital devices, written out on the board or projected].',
        'Ensure the work is carried out by each learner to completion.',
        'All tasks must be completed and submitted by 28th May 2025.',
        'Assessment should be conducted continuously as learners complete their tasks, with scores recorded on the provided score sheets on pages 10 and 11. Ensure the score sheets are printed according to the number of learners.',
        'All materials should be improvised where applicable. Schools are encouraged to reuse materials.',
    ],
    'ranges' => [
        ['level' => 'EE', 'min' => 45, 'max' => 60],
        ['level' => 'ME', 'min' => 30, 'max' => 44],
        ['level' => 'AE', 'min' => 15, 'max' => 29],
        ['level' => 'BE', 'min' => 0, 'max' => 14],
    ],
    'score_sheet' => array_map(fn (array $column) => ['number' => $column[0], 'max' => $column[1]], [
        [1, 8], [2, 4], [3, 4], [4, 4], [5, 8], [6, 4], [7, 4], [8, 4], [9, 8], [10, 7], [11, 5],
    ]),
    'parts' => [
        [
            'number' => 'I',
            'title' => 'Art and Craft',
            'marks' => 20,
            'ranges' => [
                ['level' => 'EE', 'min' => 16, 'max' => 20],
                ['level' => 'ME', 'min' => 11, 'max' => 15],
                ['level' => 'AE', 'min' => 6, 'max' => 10],
                ['level' => 'BE', 'min' => 0, 'max' => 5],
            ],
            'instructions' => [],
            'tasks' => [[
                'number' => null,
                'title' => 'Percussion instrument holder or bracelet using the macramé overhand knot',
                'marks' => 20,
                'expectation' => 'Create a percussion instrument holder or bracelet using the macramé technique with the overhand knot in two colours. The works should demonstrate knotting skills, creative colour use, functionality and craftsmanship. Refer to the rubric to ensure all the steps are correctly followed and expectations for each criterion are met. This task will be done individually and NOT in groups.',
                'materials' => [
                    'Two different colours of cotton or nylon cord (60 to 100 cm)',
                    'Scissors',
                    'Small percussion instruments for the holder option',
                    'Tape or clip to secure the cord while working',
                ],
                'options' => [
                    ['title' => 'Option 1: Percussion instrument holder or carrier', 'steps' => [
                        'Cut two pieces of cord (each 40 cm) in different colours',
                        'Tie an overhand knot at one end to create a loop',
                        'Place the instrument inside the loop and slightly tighten',
                        'Continue making evenly spaced overhand knots alternating colours to create a pattern.',
                        'Finish with a final overhand knot to create a secure handle, add available embellishments.',
                    ]],
                    ['title' => 'Option 2: Overhand knot Bracelet', 'steps' => [
                        'Cut two 30 cm pieces of cord in different colours',
                        'Tie an overhand knot at one end to create a loop',
                        'Continue making evenly spaced overhand knots alternating colours for decorative effect',
                        'Measure the bracelet around your wrist and adjust the knots accordingly',
                        'Tie the overhand knot to secure it, add available embellishments.',
                    ]],
                ],
                'grouping' => 'individual',
                'group_min' => null,
                'group_max' => null,
                'instructions' => ['Choose only ONE option.'],
                'criteria' => [
                    ['number' => 1, 'name' => 'Execution skill: knotting (overhand knot), even length', 'max_marks' => 8, 'method' => 'bands', 'page' => 7, 'items' => null, 'bands' => [
                        ['level' => 'EE', 'min' => 7, 'max' => 8, 'descriptor' => 'Correct knot. Knots evenly spaced, uniform in length and consistent and accurately secured.'],
                        ['level' => 'ME', 'min' => 5, 'max' => 6, 'descriptor' => 'Correct knot. Knots are even in length with slight inconsistencies.'],
                        ['level' => 'AE', 'min' => 3, 'max' => 4, 'descriptor' => 'Correct knot. Knots are uneven in length and/or loose.'],
                        ['level' => 'BE', 'min' => 1, 'max' => 2, 'descriptor' => 'Knots are inaccurately secure and/or incorrect. Inconsistent knot length.'],
                    ]],
                    ['number' => 2, 'name' => 'Colour use: number of colours, balance, patterns', 'max_marks' => 4, 'method' => 'bands', 'page' => 7, 'items' => null, 'bands' => [
                        ['level' => 'EE', 'min' => 4, 'max' => 4, 'descriptor' => 'Uses two colours that contrast and create patterns. Colours are balanced, and complement each other.'],
                        ['level' => 'ME', 'min' => 3, 'max' => 3, 'descriptor' => 'Use of two colours. Visible pattern or balance.'],
                        ['level' => 'AE', 'min' => 2, 'max' => 2, 'descriptor' => 'Some colour contrast and/or inconsistent pattern.'],
                        ['level' => 'BE', 'min' => 1, 'max' => 1, 'descriptor' => 'Uneven and/or no attempt in balancing colour in some sections.'],
                    ]],
                    ['number' => 3, 'name' => 'Functionality: secure holder, fitting bracelet', 'max_marks' => 4, 'method' => 'bands', 'page' => 7, 'items' => null, 'bands' => [
                        ['level' => 'EE', 'min' => 4, 'max' => 4, 'descriptor' => 'Holder securely holds instrument exceptionally well or bracelet fits and stays in place.'],
                        ['level' => 'ME', 'min' => 3, 'max' => 3, 'descriptor' => 'Holder is slightly loose or bracelet needs minor adjustments.'],
                        ['level' => 'AE', 'min' => 2, 'max' => 2, 'descriptor' => 'Holder or bracelet is unstable and does not stay in place.'],
                        ['level' => 'BE', 'min' => 1, 'max' => 1, 'descriptor' => 'Holder unfunctional or bracelet falls apart.'],
                    ]],
                    ['number' => 4, 'name' => 'Craftsmanship', 'max_marks' => 4, 'method' => 'bands', 'page' => 7, 'items' => null, 'bands' => [
                        ['level' => 'EE', 'min' => 4, 'max' => 4, 'descriptor' => 'Neat, with great attention to detail with no frayed ends or loose knots.'],
                        ['level' => 'ME', 'min' => 3, 'max' => 3, 'descriptor' => 'Neat, work with no frayed ends or loose knots.'],
                        ['level' => 'AE', 'min' => 2, 'max' => 2, 'descriptor' => 'Some visible fraying or loose ends.'],
                        ['level' => 'BE', 'min' => 1, 'max' => 1, 'descriptor' => 'Visible frayed ends and/or loose knots.'],
                    ]],
                ],
            ]],
        ],
        [
            'number' => 'II',
            'title' => 'Music',
            'marks' => 20,
            'ranges' => [
                ['level' => 'EE', 'min' => 16, 'max' => 20],
                ['level' => 'ME', 'min' => 11, 'max' => 15],
                ['level' => 'AE', 'min' => 6, 'max' => 10],
                ['level' => 'BE', 'min' => 0, 'max' => 5],
            ],
            'instructions' => [],
            'tasks' => [[
                'number' => null,
                'title' => 'Practical performance of a Kenyan patriotic song',
                'marks' => 20,
                'expectation' => 'This is a practical performance of a Kenyan Patriotic Song. Note: The Kenya National Anthem, the East African Community Anthem and Political songs are NOT patriotic songs.',
                'materials' => [],
                'options' => [],
                'grouping' => 'group',
                'group_min' => 12,
                'group_max' => 15,
                'instructions' => [
                    'Working in groups of 12 to 15 members, learners are required to identify and learn a Kenyan Patriotic Song in Kiswahili for a performance duration of 2 - 3 minutes. This could be sourced from the internet using a digital device.',
                    'The learners should perform the Patriotic Song for assessment, incorporating the following expressive elements: accuracy in pitch; accuracy in rhythm; proper articulation of words; appropriateness of gestures and expressions; accompaniment using appropriate percussion instrument.',
                ],
                'criteria' => [
                    ['number' => 5, 'name' => 'Accuracy of pitch and rhythm', 'max_marks' => 8, 'method' => 'bands', 'page' => 8, 'items' => null, 'bands' => [
                        ['level' => 'EE', 'min' => 7, 'max' => 8, 'descriptor' => 'Confidently and comfortably sings in accurate pitch and rhythm throughout the performance.'],
                        ['level' => 'ME', 'min' => 5, 'max' => 6, 'descriptor' => 'Sings with accurate pitch and rhythm throughout the performance.'],
                        ['level' => 'AE', 'min' => 3, 'max' => 4, 'descriptor' => 'Sings with some inaccuracies in either pitch or rhythm.'],
                        ['level' => 'BE', 'min' => 1, 'max' => 2, 'descriptor' => 'Sings with inaccuracies in both pitch and rhythm throughout the performance.'],
                    ]],
                    ['number' => 6, 'name' => 'Articulation of words', 'max_marks' => 4, 'method' => 'bands', 'page' => 8, 'items' => null, 'bands' => [
                        ['level' => 'EE', 'min' => 4, 'max' => 4, 'descriptor' => 'Sings with clearly pronounced words in an expressive tone throughout the performance.'],
                        ['level' => 'ME', 'min' => 3, 'max' => 3, 'descriptor' => 'Sings with clear pronunciation of words throughout the performance.'],
                        ['level' => 'AE', 'min' => 2, 'max' => 2, 'descriptor' => 'Sings with some unclearly pronounced words in the performance.'],
                        ['level' => 'BE', 'min' => 1, 'max' => 1, 'descriptor' => 'Sings with unclearly pronounced words throughout the performance.'],
                    ]],
                    ['number' => 7, 'name' => 'Use of gestures and expressions', 'max_marks' => 4, 'method' => 'bands', 'page' => 8, 'items' => null, 'bands' => [
                        ['level' => 'EE', 'min' => 4, 'max' => 4, 'descriptor' => 'Artistically and imaginatively uses gestures and expressions in portraying the mood and meaning of the message in the patriotic song.'],
                        ['level' => 'ME', 'min' => 3, 'max' => 3, 'descriptor' => 'Uses suitable gestures and expressions in portraying the mood and meaning of the message in the patriotic song.'],
                        ['level' => 'AE', 'min' => 2, 'max' => 2, 'descriptor' => 'Uses some gestures and expressions with a few inadequacies in portraying the mood and meaning of the message in the patriotic song.'],
                        ['level' => 'BE', 'min' => 1, 'max' => 1, 'descriptor' => 'Uses inappropriate gestures and expressions that neither portray the mood nor the meaning of the message in the patriotic song.'],
                    ]],
                    ['number' => 8, 'name' => 'Accompaniment using appropriate percussion instrument', 'max_marks' => 4, 'method' => 'bands', 'page' => 8, 'items' => null, 'bands' => [
                        ['level' => 'EE', 'min' => 4, 'max' => 4, 'descriptor' => 'Appropriately uses a variety of percussion instruments and rhythmic patterns to accompany the song.'],
                        ['level' => 'ME', 'min' => 3, 'max' => 3, 'descriptor' => 'Appropriately uses percussion instrument(s) to accompany the song.'],
                        ['level' => 'AE', 'min' => 2, 'max' => 2, 'descriptor' => 'Uses percussion instrument(s) with some inconsistencies in maintaining a steady beat.'],
                        ['level' => 'BE', 'min' => 1, 'max' => 1, 'descriptor' => 'Uses percussion instrument(s) with a lot inconsistencies in maintaining a steady beat.'],
                    ]],
                ],
            ]],
        ],
        [
            'number' => 'III',
            'title' => 'Physical and Health Education',
            'marks' => 20,
            'ranges' => [
                ['level' => 'EE', 'min' => 16, 'max' => 20],
                ['level' => 'ME', 'min' => 11, 'max' => 15],
                ['level' => 'AE', 'min' => 6, 'max' => 10],
                ['level' => 'BE', 'min' => 0, 'max' => 5],
            ],
            'instructions' => [
                'Guide the learners to the track/field or a safe area for performing the task.',
                'Ensure safety of all learners as they perform the task.',
                'Allow the learner to perform the assessment activity one at a time or organise learners in appropriate groups.',
                'Ensure that learners perform adequate warm up prior to the assessment.',
                'Mark a straight line from where the learners will perform the sprint start.',
                'Score each learner individually.',
                'Use the checklist provided to assess the learner’s competencies in the specified tasks.',
                'Use the scoring guides provided to rate each learner’s performance.',
                'Learner(s) with disability should be guided / supported by peers/teachers/teacher aides or any other authorised personnel to undertake or when undertaking the tasks.',
            ],
            'tasks' => [
                [
                    'number' => '9', 'title' => 'Performance task: Elongated sprint starts', 'marks' => 8,
                    'expectation' => null, 'materials' => [], 'options' => [], 'grouping' => 'individual', 'group_min' => null, 'group_max' => null, 'instructions' => [],
                    'criteria' => [[
                        'number' => 9, 'name' => 'Performing the elongated sprint start technique', 'max_marks' => 8, 'method' => 'checklist', 'page' => 5,
                        'items' => [
                            ['number' => null, 'skill' => 'On your mark command', 'descriptor' => 'Being in a crouch position', 'marks' => 1],
                            ['number' => null, 'skill' => 'On your mark command', 'descriptor' => 'Placing the hands on behind the starting line shoulder width apart', 'marks' => 1],
                            ['number' => null, 'skill' => 'On your mark command', 'descriptor' => 'Placing the toes of the leading leg just behind the starting line', 'marks' => 1],
                            ['number' => null, 'skill' => 'On your mark command', 'descriptor' => 'Placing the knee of the rear leg behind the heal of the leading leg', 'marks' => 1],
                            ['number' => null, 'skill' => 'Set command', 'descriptor' => 'Raising the hips slightly above shoulders with the back straight', 'marks' => 1],
                            ['number' => null, 'skill' => 'Set command', 'descriptor' => 'Eyes focused just ahead of the start line', 'marks' => 1],
                            ['number' => null, 'skill' => 'Go command', 'descriptor' => 'Pushing off powerfully with the front leg to initiate forward momentum. Immediate response and quick reaction time', 'marks' => 1],
                            ['number' => null, 'skill' => 'Demonstrating the core competency of learning to learn', 'descriptor' => 'Knowing own strength and weaknesses, having positive attitude towards performance of the activities/tasks, demonstrating resilience and persistence to excel and showing intrinsic motivation for performing tasks (showing any of the attributes)', 'marks' => 1],
                        ],
                        'bands' => $sprintBands([
                            ['EE', 7, 8, 'Learner who correctly performs 7 to 8 the elongated sprint start technique'],
                            ['ME', 5, 6, 'Learner who correctly performs 5 to 6 skills of the elongated sprint start technique'],
                            ['AE', 3, 4, 'Learner who correctly performs 3 to 4 skills of the elongated sprint start technique'],
                            ['BE', 0, 2, 'Learner who correctly performs only 2, 1 or none of the skills specified for the elongated sprint start technique'],
                        ]),
                    ]],
                ],
                [
                    'number' => '10', 'title' => 'Performance task: Sprinting', 'marks' => 7,
                    'expectation' => null, 'materials' => [], 'options' => [], 'grouping' => 'individual', 'group_min' => null, 'group_max' => null, 'instructions' => [],
                    'criteria' => [[
                        'number' => 10, 'name' => 'Sprinting', 'max_marks' => 7, 'method' => 'checklist', 'page' => 6,
                        'items' => [
                            ['number' => 1, 'skill' => 'Acceleration', 'descriptor' => 'Arms swing forcefully in a coordinated motion with the legs. The opposite arm moves with the opposite leg', 'marks' => 1],
                            ['number' => 2, 'skill' => 'Leg action', 'descriptor' => 'First few strides are short and quick, emphasizing power and stability. As speed builds, strides lengthen naturally.', 'marks' => 1],
                            ['number' => 3, 'skill' => 'Arm action', 'descriptor' => 'Elbows are bent at approximately 90 degrees, and arm movements are compact and efficient.', 'marks' => 1],
                            ['number' => 4, 'skill' => 'Body alignment', 'descriptor' => 'Body leans forward about 45 degrees from the ankles to channel energy into forward motion and speed', 'marks' => 1],
                            ['number' => 5, 'skill' => 'Focus', 'descriptor' => 'The head is relaxed and eyes focused ahead', 'marks' => 1],
                            ['number' => 5, 'skill' => 'Speed maintenance', 'descriptor' => 'The body assumes and upright position and rhythms maintained upon acquiring top speed', 'marks' => 1],
                            ['number' => 7, 'skill' => 'Demonstration of integrity', 'descriptor' => 'Avoids conflicts with others, displays honesty, and follows all the guidelines and instructions given', 'marks' => 1],
                        ],
                        'bands' => $sprintBands([
                            ['EE', 7, 7, 'Learner who correctly performs all the 7 Sprinting skills'],
                            ['ME', 5, 6, 'Learner who correctly performs 5 to 6 Sprinting skills'],
                            ['AE', 3, 4, 'Learner who correctly performs 3 to 4 Sprinting skills'],
                            ['BE', 0, 2, 'Learner who correctly performs only 2, 1 or none of the Sprinting skills specified'],
                        ]),
                    ]],
                ],
                [
                    'number' => '11', 'title' => 'Sportsmanship', 'marks' => 5,
                    'expectation' => null, 'materials' => [], 'options' => [], 'grouping' => 'individual', 'group_min' => null, 'group_max' => null, 'instructions' => [],
                    'criteria' => [[
                        'number' => 11, 'name' => 'Sportsmanship', 'max_marks' => 5, 'method' => 'checklist', 'page' => 6,
                        'items' => [
                            ['number' => 1, 'skill' => 'Positive attitude and commitment', 'descriptor' => 'Shows enthusiasm and effort regardless of challenges or difficulties, maintains positive mindset, and demonstrates willingness to perform tasks even when they are challenging', 'marks' => 1],
                            ['number' => 2, 'skill' => 'Fair play and honesty', 'descriptor' => 'Follows the rules. Admits mistakes, such as fouls or rule violations, even if unnoticed and always acts with integrity while avoiding unfair advantages.', 'marks' => 1],
                            ['number' => 3, 'skill' => 'Teamwork and cooperation', 'descriptor' => 'Encourages and supports teammates rather than laying blames, communicates effectively and works well with others', 'marks' => 1],
                            ['number' => 4, 'skill' => 'Responsibility', 'descriptor' => 'Takes responsibility for personal actions and behaviour, leads by example in promoting good sportsmanship.', 'marks' => 1],
                            ['number' => 5, 'skill' => 'Safety awareness', 'descriptor' => 'Running on own lane, not distracting/tripping/blocking others, or not inconveniencing other in any way, and ensuring that the running space is safe', 'marks' => 1],
                        ],
                        'bands' => $sprintBands([
                            ['EE', 5, 5, 'Learner who demonstrates all the 5 attributes of sportsmanship'],
                            ['ME', 3, 4, 'Learner who demonstrates 3 or 4 attributes of sportsmanship'],
                            ['AE', 2, 2, 'Learner who demonstrates 2 attributes of sportsmanship'],
                            ['BE', 0, 1, 'Learner who demonstrates only 1 or none of the attributes of sportsmanship'],
                        ]),
                    ]],
                ],
            ],
        ],
    ],
];

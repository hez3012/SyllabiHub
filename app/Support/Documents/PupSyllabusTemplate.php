<?php

namespace App\Support\Documents;

/**
 * The default PUP course syllabus structure (DEC-150, DEC-154).
 *
 * Institutional sections carry their content; every other section keeps its
 * outline and starts empty for the faculty to complete.
 */
final class PupSyllabusTemplate
{
    /**
     * @return list<array{key: string, title: string, html: string}>
     */
    public static function sections(): array
    {
        return [
            ['key' => 'course_information', 'title' => '', 'html' => self::courseInformation()],
            ['key' => 'institutional', 'title' => '', 'html' => self::institutional()],
            ['key' => 'program_learning_outcomes', 'title' => 'PROGRAM LEARNING OUTCOMES (PLO)', 'html' => self::plo()],
            ['key' => 'course_learning_outcomes', 'title' => 'COURSE LEARNING OUTCOMES (CLO)', 'html' => self::clo()],
            ['key' => 'obtl_plan', 'title' => 'OUTCOMES-BASED TEACHING AND LEARNING PLAN (OBTL PLAN)', 'html' => self::obtl()],
            ['key' => 'references', 'title' => 'LIST OF REFERENCES', 'html' => self::references()],
            ['key' => 'classroom_policy', 'title' => 'CLASSROOM POLICY', 'html' => self::classroomPolicy()],
            ['key' => 'grading', 'title' => 'GRADING SYSTEM', 'html' => self::grading()],
            ['key' => 'requirements', 'title' => 'COURSE REQUIREMENT/S', 'html' => '<p></p>'],
            ['key' => 'signatories', 'title' => 'SIGNATORIES', 'html' => self::signatories()],
        ];
    }

    public static function structure(): array
    {
        return [
            'version' => 1,
            'page' => [
                'width_in' => 13,
                'height_in' => 8.5,
                'orientation' => 'landscape',
                'margins_in' => ['top' => 1.0, 'right' => 0.6, 'bottom' => 0.9, 'left' => 0.6],
            ],
            'header' => 'PUP-TAGUIG - COURSE SYLLABUS',
            'footer' => 'Page {PAGE} of {NUMPAGES}',
            'fonts' => [
                'body' => ['name' => 'Verdana', 'size' => 11],
                'outline' => ['name' => 'Tahoma', 'size' => 11],
                'title' => ['name' => 'Tahoma', 'size' => 16],
                'header' => ['name' => 'Calibri', 'size' => 14],
                'footer' => ['name' => 'Arial', 'size' => 8],
            ],
            'sections' => self::sections(),
        ];
    }

    /**
     * @param  array<int, array{html?: string}>|null  $sections
     */
    public static function html(?array $sections = null): string
    {
        $sections ??= self::sections();

        $html = '';

        foreach ($sections as $section) {
            $html .= ($section['html'] ?? '');
        }

        return $html;
    }

    private static function courseInformation(): string
    {
        return '<h1>COURSE SYLLABUS</h1>'
            .'<table><tbody>'
            .'<tr><td><strong>Course Code</strong></td><td></td><td><strong>Course Title</strong></td><td></td><td><strong>Course Credit</strong></td><td></td></tr>'
            .'<tr><td><strong>Pre-Requisites</strong></td><td></td><td><strong>Co-Requisites</strong></td><td></td><td><strong>Semester</strong></td><td></td></tr>'
            .'<tr><td colspan="2"><strong>Course Description</strong></td><td colspan="4"></td></tr>'
            .'</tbody></table>';
    }

    private static function institutional(): string
    {
        return '<table><tbody>'
            .'<tr><td><strong>VISION</strong></td><td colspan="5">A Leading Comprehensive Polytechnic University in Asia</td></tr>'
            .'<tr><td><strong>MISSION</strong></td><td colspan="5">Advance an inclusive, equitable, and globally relevant polytechnic education towards national development.</td></tr>'
            .'<tr><td><strong>QUALITY POLICY STATEMENT</strong></td><td colspan="5">The Polytechnic University of the Philippines commits to provide inclusive and equitable quality education and promote lifelong learning opportunities for human advancement and social transformation through re-engineered polytechnic academic programs. Toward this end, we, the members of the PUP Community will vigorously and steadfastly endeavor to continuously improve the standard of University services to the satisfaction of our clients through the adoption and continuous review of our Quality Management System.</td></tr>'
            .'<tr><td><strong>INSTITUTIONAL LEARNING OUTCOMES (ILO)</strong></td><td colspan="5">'
            .'<p>As a polytechnic state university, PUP shall develop its students to possess:</p>'
            .'<ol>'
            .'<li><strong>Critical and Creative Thinking.</strong> Graduates use their rational and reflective thinking as well as innovative abilities to life situations in order to push boundaries, realize possibilities, and deepen their interdisciplinary, multidisciplinary, and/or transdisciplinary understanding of the world.</li>'
            .'<li><strong>Effective Communication.</strong> Graduates apply the four macro skills in communication (reading, writing, listening, and speaking), through conventional and digital means, and are able to use these skills in solving problems, making decisions, and articulating thoughts when engaging with people in various circumstances.</li>'
            .'<li><strong>Strong Service Orientation.</strong> Graduates exemplify strong commitment to service excellence for the people, the clientele, industry, and other sectors.</li>'
            .'<li><strong>Adept and Responsible Use or Development of Technology.</strong> Graduates demonstrate optimized and responsible use of state-of-the-art technologies of their profession. They possess digital learning abilities, including technical, numerical, and/or technopreneurial skills.</li>'
            .'<li><strong>Passion for Lifelong Learning.</strong> Graduates perform and function in society by taking responsibility in their quest for further improvement through lifelong learning.</li>'
            .'</ol>'
            .'</td></tr>'
            .'<tr><td><strong>COLLEGE GOALS AND OBJECTIVES</strong></td><td colspan="5">'
            .'<p>The Polytechnic University of the Philippines – Taguig Campus aims to achieve the following goals:</p>'
            .'<ol>'
            .'<li>Offer curricula which are relevant and responsive to the changing needs of the industry and society;</li>'
            .'<li>Provide trainings to students that will enable them to become potent instruments to socio-economic development;</li>'
            .'<li>Prepare students to become productive, creative, innovative, and dynamic in their chosen fields of specialization;</li>'
            .'<li>Provide state-of-the-art facilities of learning to optimize student development;</li>'
            .'<li>Inculcate appropriate values that are necessary to build a humane, disciplined, nationalist, and independent society;</li>'
            .'<li>Tap potentials of students, faculty, administrative staff and other stakeholders in formulating policies for institutional development;</li>'
            .'<li>Involve all stakeholders in enhancing programs for student, faculty and employee development;</li>'
            .'<li>Partner with industry and other research institutions to strengthen the research capabilities of faculty, employees and students;</li>'
            .'<li>Facilitate presentation of research outputs in international fora and their publication in recognized journals;</li>'
            .'<li>Undertake outreach and research-based extension programs by tapping the expertise and other resources of all stakeholders; and</li>'
            .'<li>Produce technologies for commercialization and livelihood improvement.</li>'
            .'</ol>'
            .'</td></tr>'
            .'</tbody></table>';
    }

    private static function plo(): string
    {
        return '<h2>PROGRAM LEARNING OUTCOMES (PLO)</h2>'
            .'<table><tbody>'
            .'<tr><td colspan="2"><strong>Program Learning Outcomes</strong></td><td colspan="9" style="text-align: center;"><strong>Alignment to ILOs</strong></td></tr>'
            .'<tr><td colspan="2"></td><td>1</td><td>2</td><td>3</td><td>4</td><td>5</td><td>6</td><td>7</td><td>8</td><td>9</td></tr>'
            .'<tr><td colspan="2"></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>'
            .'<tr><td colspan="2"></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>'
            .'</tbody></table>';
    }

    private static function clo(): string
    {
        return '<h2>COURSE LEARNING OUTCOMES (CLO)</h2>'
            .'<table><tbody>'
            .'<tr><td colspan="2"><strong>Course Learning Outcomes</strong></td><td colspan="8" style="text-align: center;"><strong>Alignment to PLOs</strong></td></tr>'
            .'<tr><td colspan="2"></td><td>1</td><td>2</td><td>3</td><td>4</td><td>5</td><td>6</td><td>7</td><td>8</td></tr>'
            .'<tr><td colspan="2"></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>'
            .'<tr><td colspan="2"></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>'
            .'</tbody></table>';
    }

    private static function obtl(): string
    {
        return '<h2>OUTCOMES-BASED TEACHING AND LEARNING PLAN (OBTL PLAN)</h2>'
            .'<table><tbody>'
            .'<tr><td rowspan="2"><strong>Week</strong></td><td rowspan="2"><strong>Desired Learning Outcomes (DLOs)</strong></td><td rowspan="2"><strong>Learning Content / Topics</strong></td><td colspan="2"><strong>Instructional Delivery Design</strong></td><td colspan="2"><strong>Assessment</strong></td><td rowspan="2"><strong>Alignment to CLOs</strong></td></tr>'
            .'<tr><td>Face-to-Face</td><td>Flexible Teaching and Learning Activities (FLTAs)</td><td>Face-to-Face</td><td>FLTAs</td></tr>'
            .'<tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>'
            .'<tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>'
            .'</tbody></table>';
    }

    private static function references(): string
    {
        return '<h2>LIST OF REFERENCES</h2><p><strong>BOOKS:</strong></p><p><strong>WEBSITES:</strong></p>';
    }

    private static function classroomPolicy(): string
    {
        return '<h2>CLASSROOM POLICY</h2>'
            .'<table><tbody>'
            .'<tr><td><strong>FACE-TO-FACE DELIVERY</strong></td><td><strong>FLEXIBLE TEACHING AND LEARNING ACTIVITIES (FLTAs)</strong></td></tr>'
            .'<tr><td></td><td></td></tr>'
            .'</tbody></table>';
    }

    private static function grading(): string
    {
        return '<h2>GRADING SYSTEM</h2>'
            .'<table><tbody>'
            .'<tr><td><strong>Mid Term</strong></td><td><strong>Final Term</strong></td></tr>'
            .'<tr><td>Class Standing / Exercises / Activities / Summative Quizzes / Recitation</td><td>Class Standing / Exercises / Activities / Summative Quizzes / Recitation</td></tr>'
            .'<tr><td></td><td></td></tr>'
            .'</tbody></table>';
    }

    private static function signatories(): string
    {
        return '<h2>SIGNATORIES</h2>'
            .'<table><tbody>'
            .'<tr><td><strong>Prepared by:</strong></td><td><strong>Reviewed and checked by:</strong></td><td><strong>Recommending Approval:</strong></td><td><strong>Approved by:</strong></td></tr>'
            .'<tr><td></td><td></td><td></td><td></td></tr>'
            .'</tbody></table>';
    }
}

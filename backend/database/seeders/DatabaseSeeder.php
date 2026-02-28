<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\KnowledgeBase;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@gsu.ac.zw',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);

        // Create regular user
        User::create([
            'name' => 'Test User',
            'email' => 'user@gsu.ac.zw',
            'password' => Hash::make('user123'),
            'role' => 'user',
        ]);

        // Seed Knowledge Base
        $faqs = [
            [
                'category' => 'Admissions',
                'question' => 'How do I apply for admission to GSU?',
                'answer' => 'To apply for admission to Gwanda State University, you need to visit our admissions portal at www.gsu.ac.zw/admissions. You can apply online by filling out the application form and submitting required documents including academic certificates, ID copy, and application fee receipt.',
                'keywords' => 'apply, admission, application, how to apply, admission process',
                'priority' => 10,
            ],
            [
                'category' => 'Admissions',
                'question' => 'What are the admission requirements?',
                'answer' => 'Admission requirements vary by program. Generally, you need at least 5 O-Level passes including English and Mathematics. For degree programs, you typically need 2 A-Level passes. Specific requirements for each program are available on our website.',
                'keywords' => 'requirements, admission requirements, entry requirements, qualifications',
                'priority' => 9,
            ],
            [
                'category' => 'Programmes',
                'question' => 'What programmes does GSU offer?',
                'answer' => 'GSU offers a wide range of undergraduate and postgraduate programmes across various faculties including Engineering, Business, Agriculture, Education, and ICTS. Visit our programmes page for a complete list of available courses.',
                'keywords' => 'programmes, courses, degrees, what courses, available programmes',
                'priority' => 10,
            ],
            [
                'category' => 'Fees',
                'question' => 'How much are the tuition fees?',
                'answer' => 'Tuition fees vary by programme and level of study. For current fee structures, please contact the Finance Department at finance@gsu.ac.zw or visit the Finance Office. Fees can also be found in the student handbook.',
                'keywords' => 'fees, tuition, cost, payment, how much, fee structure',
                'priority' => 9,
            ],
            [
                'category' => 'Fees',
                'question' => 'What payment methods are accepted?',
                'answer' => 'GSU accepts various payment methods including bank transfers, mobile money (EcoCash, OneMoney), and cash payments at the Finance Office. Payment details are provided upon registration.',
                'keywords' => 'payment, payment methods, how to pay, bank transfer, mobile money',
                'priority' => 7,
            ],
            [
                'category' => 'Academic Calendar',
                'question' => 'When does the academic year start?',
                'answer' => 'The academic year typically starts in August/September. The exact dates are published in the academic calendar which is available on the university website and student portal.',
                'keywords' => 'academic year, semester, start date, calendar, when does school start',
                'priority' => 8,
            ],
            [
                'category' => 'Library Services',
                'question' => 'What are the library operating hours?',
                'answer' => 'The library is open Monday to Friday from 8:00 AM to 8:00 PM, and on Saturdays from 9:00 AM to 1:00 PM. Extended hours are available during examination periods.',
                'keywords' => 'library, library hours, library services, when is library open',
                'priority' => 7,
            ],
            [
                'category' => 'Library Services',
                'question' => 'How do I access online library resources?',
                'answer' => 'You can access online library resources through the library portal using your student credentials. The library also provides access to various databases and e-books. Contact the library staff for assistance.',
                'keywords' => 'online library, e-books, databases, library resources, digital library',
                'priority' => 6,
            ],
            [
                'category' => 'ICTS Support',
                'question' => 'How do I get ICT support?',
                'answer' => 'For ICT support, you can contact the ICTS Department at icts@gsu.ac.zw, visit the ICTS Help Desk, or call the support hotline. Support is available during working hours.',
                'keywords' => 'ICTS, IT support, technical support, help desk, computer problems',
                'priority' => 10,
            ],
            [
                'category' => 'ICTS Support',
                'question' => 'How do I reset my student portal password?',
                'answer' => 'To reset your student portal password, visit the portal login page and click on "Forgot Password". Enter your student number or email, and you will receive password reset instructions.',
                'keywords' => 'password reset, forgot password, student portal, login problems',
                'priority' => 8,
            ],
            [
                'category' => 'General',
                'question' => 'Where is GSU located?',
                'answer' => 'Gwanda State University is located in Gwanda, Matabeleland South Province, Zimbabwe. The main campus address is available on our website.',
                'keywords' => 'location, address, where, campus location',
                'priority' => 6,
            ],
            [
                'category' => 'General',
                'question' => 'How do I contact the university?',
                'answer' => 'You can contact GSU through email at info@gsu.ac.zw, by phone, or by visiting the main administration office. Contact details for specific departments are available on our website.',
                'keywords' => 'contact, phone number, email, how to contact, get in touch',
                'priority' => 7,
            ],
        ];

        foreach ($faqs as $faq) {
            KnowledgeBase::create($faq);
        }
    }
}

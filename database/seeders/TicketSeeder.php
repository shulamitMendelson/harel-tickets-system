<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Ticket;

class TicketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // יצירת הנתונים ללא שדה user_id כדי להתאים למבנה ה-DB הקיים שלך
        Ticket::create([
            'title' => 'תקלה בהתחברות למערכת',
            'description' => 'לא מצליח להתחבר מהבוקר - שגיאת הרשאות',
            'status' => 'open',
            'priority' => 'high',
        ]);

        Ticket::create([
            'title' => 'בקשה לשחזור סיסמה',
            'description' => 'נעלמה הסיסמה הישנה לאחר עדכון גרסה',
            'status' => 'in_progress',
            'priority' => 'medium',
        ]);

        Ticket::create([
            'title' => 'שגיאה בטעינת דף התשלום',
            'description' => 'קוד שגיאה 500 ברכישת מנוי שנתי',
            'status' => 'open',
            'priority' => 'low',
        ]);
    }
}
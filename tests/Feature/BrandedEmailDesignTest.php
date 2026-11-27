<?php

namespace Tests\Feature;

use App\Mail\BrandedNotificationMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\EmailSamples;
use Tests\TestCase;

class BrandedEmailDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_notification_renders_themed_html_text_and_inline_assets_without_external_delivery(): void
    {
        $user=EmailSamples::user();
        $transport=Mail::mailer('array')->getSymfonyTransport();

        foreach(EmailSamples::notifications() as $name=>$notification){
            $mail=$notification->toMail($user);
            $this->assertInstanceOf(BrandedNotificationMail::class,$mail,$name);
            $this->assertNotSame('Kabar wishlist-mu',$mail->category,$name);
            Mail::mailer('array')->send($mail);
            $message=$transport->messages()->last()->getOriginalMessage();
            $html=$message->getHtmlBody();$text=$message->getTextBody();
            $this->assertStringContainsString('Dari wishlist, jadi milikmu.',$html,$name);
            $this->assertStringContainsString('#50382e',$html,$name);
            $this->assertStringContainsString('#fcf9f5',$html,$name);
            $this->assertStringNotContainsString('#2d63d7',$html,$name);
            $this->assertStringContainsString($mail->headline,$text,$name);
            $this->assertStringContainsString($mail->actionUrl,$text,$name);
            $this->assertStringContainsString('Tombol belum terbuka?',$html,$name);
            $this->assertStringNotContainsString('<script',$html,$name);
            $this->assertCount(2,$message->getAttachments(),$name);
            foreach($message->getAttachments() as $part)$this->assertSame('inline',$part->getDisposition(),$name);
        }
        $this->assertCount(14,$transport->messages());
    }

    public function test_email_escapes_user_content_and_preserves_transaction_details(): void
    {
        $mail=new BrandedNotificationMail('Pesan uji','<script>alert(1)</script>','Tagihan baru',['<b>Input customer</b>'],'Lihat tagihan','https://example.test/invoices/1',details:['Nomor tagihan'=>'INV-001','Nominal'=>'Rp150.000']);
        $mail->to('preview@example.test');
        $html=$mail->render();
        $this->assertStringContainsString('&lt;script&gt;',$html);
        $this->assertStringContainsString('&lt;b&gt;Input customer&lt;/b&gt;',$html);
        $this->assertStringContainsString('INV-001',$html);
        $this->assertStringContainsString('Rp150.000',$html);
        $this->assertStringNotContainsString('<script>',$html);
    }
}

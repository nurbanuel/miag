<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'header_menu',
        'footer_about_text',
        'footer_quick_links',
        'footer_legal_links',
        'footer_copyright_text',
        'corporate_page_title',
        'corporate_page_subtitle',
        'contact_email',
        'contact_phone',
        'contact_address',
        'social_facebook',
        'social_x',
        'social_instagram',
    ];

    protected function casts(): array
    {
        return [
            'header_menu' => 'array',
            'footer_quick_links' => 'array',
            'footer_legal_links' => 'array',
        ];
    }

    /** tel: bağlantısı için uluslararası biçim: "0312 473 84 24" -> "+903124738424". */
    public function getContactPhoneHrefAttribute(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->contact_phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with((string) $this->contact_phone, '+')) {
            return '+'.$digits;
        }
        if (str_starts_with($digits, '90') && strlen($digits) === 12) {
            return '+'.$digits;
        }

        return '+90'.ltrim($digits, '0');
    }

    /**
     * Doldurulmuş sosyal medya hesapları: ağ adı, kullanıcı adı (adresten çıkarılır) ve adres.
     *
     * @return list<array{key: string, label: string, handle: string, url: string}>
     */
    public function socialLinks(): array
    {
        $networks = ['facebook' => 'Facebook', 'x' => 'X', 'instagram' => 'Instagram'];
        $links = [];

        foreach ($networks as $key => $label) {
            $url = trim((string) $this->{'social_'.$key});
            if ($url === '') {
                continue;
            }

            $handle = trim((string) parse_url($url, PHP_URL_PATH), '/');
            $links[] = ['key' => $key, 'label' => $label, 'handle' => ltrim($handle, '@') ?: $url, 'url' => $url];
        }

        return $links;
    }
}

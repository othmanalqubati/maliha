<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * مسودات أولية للسياسات والأسئلة الشائعة — تُنشأ فقط إذا لم تكن موجودة ولا تستبدل ما عدّلته الإدارة.
 * كل السياسات تُعلَّم «تحتاج مراجعة»: هي نقطة بداية تشغيلية وليست نصوصًا قانونية معتمدة.
 * القيم بين [قوسين] يجب تحديدها قبل النشر.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->policies() as $i => $policy) {
            Page::firstOrCreate(['slug' => $policy['slug']], [
                'type' => 'policy',
                'title' => $policy['title'],
                'body' => $policy['body'],
                'is_published' => true,
                'needs_review' => true,
                'sort_order' => $i,
            ]);
        }

        if (Faq::query()->doesntExist()) {
            foreach ($this->faqs() as $i => [$question, $answer]) {
                Faq::create(['question' => $question, 'answer' => $answer, 'sort_order' => $i + 1, 'is_active' => true]);
            }
        }
    }

    private function policies(): array
    {
        return [
            [
                'slug' => 'shipping-policy',
                'title' => ['ar' => 'سياسة الشحن والتوصيل', 'en' => 'Shipping & delivery policy'],
                'body' => [
                    'ar' => "## مناطق التوصيل\n\nنوصّل إلى المناطق المفعّلة في صفحة «مناطق التوصيل» فقط. تظهر رسوم التوصيل ومدته المتوقعة لكل منطقة قبل تأكيد الطلب.\n\n## مدة التجهيز ومدة التوصيل\n\nمدة تجهيز المنتج منفصلة عن مدة التوصيل:\n\n- المنتجات الجاهزة تُسلَّم لجهة التوصيل خلال [1–2] يوم عمل من تأكيد الطلب.\n- المنتجات التي تُجهَّز حسب الطلب تحتاج المدة الموضحة في صفحة كل منتج، وتبدأ بعد تأكيد الطلب.\n- تُحسب المدد بأيام العمل ولا تشمل العطلة الأسبوعية والإجازات الرسمية.\n\nجميع المواعيد المعروضة تقديرية، ونبلغك بالموعد المؤكد بعد تأكيد الطلب أو عند أي تأخير.\n\n## الطلبات المختلطة\n\nإذا احتوى طلبك على منتجات جاهزة وأخرى تُجهَّز حسب الطلب، يُشحن الطلب كاملًا بعد اكتمال تجهيز جميع القطع، ما لم يُتفق على غير ذلك.\n\n## الاستلام\n\nيرجى التأكد من صحة رقم الهاتف والعنوان وأقرب معلم. في حال تعذّر التواصل أو التسليم نتواصل معك لإعادة الجدولة، وقد تُضاف رسوم توصيل إضافية [حدّدي السياسة].",
                    'en' => "## Delivery areas\n\nWe deliver only to the areas enabled on the “Delivery areas” page. The delivery fee and expected time for each area are shown before you confirm your order.\n\n## Preparation time vs delivery time\n\nPreparation time is separate from delivery time:\n\n- Ready items are handed to the courier within [1–2] working days of order confirmation.\n- Made-to-order items need the time shown on each product page, starting after confirmation.\n- Times are counted in working days and exclude the weekly day off and public holidays.\n\nAll dates shown are estimates; we confirm the date after confirming your order or if there is any delay.\n\n## Mixed orders\n\nIf your order contains both ready and made-to-order items, it ships complete once every item is ready, unless agreed otherwise.\n\n## Receiving your order\n\nPlease make sure your phone number, address and nearest landmark are correct. If delivery fails we will contact you to reschedule; an extra delivery fee may apply [set the policy].",
                ],
            ],
            [
                'slug' => 'returns-policy',
                'title' => ['ar' => 'سياسة الاستبدال والاسترجاع', 'en' => 'Exchange & returns policy'],
                'body' => [
                    'ar' => "## المنتجات الجاهزة\n\nيمكن طلب الاستبدال أو الاسترجاع خلال [3] أيام من الاستلام بشرط أن يكون المنتج بحالته الأصلية وغير مستخدم ومع تغليفه.\n\n## المنتجات المجهّزة حسب الطلب والتصاميم الخاصة\n\nالمنتجات التي تُجهَّز أو تُصمَّم خصيصًا وفق اختيارك لا تُسترجع إلا في حال وجود عيب تصنيع أو اختلاف عن المواصفات المتفق عليها.\n\n## العيوب والاختلاف\n\nإذا وصلك منتج به عيب أو مختلف عن طلبك، تواصلي معنا خلال [48] ساعة من الاستلام مع صور واضحة، وسنعالج الطلب بالاستبدال أو الاسترجاع.\n\n## رسوم التوصيل\n\n[حدّدي من يتحمل رسوم التوصيل في حالات الاستبدال والاسترجاع.]\n\n## طريقة الاسترداد\n\nيُعاد المبلغ بنفس طريقة الدفع أو بالطريقة المتفق عليها خلال [7] أيام عمل من استلام المنتج المرتجع وفحصه.",
                    'en' => "## Ready items\n\nYou may request an exchange or return within [3] days of receipt, provided the item is in its original, unused condition with its packaging.\n\n## Made-to-order and custom designs\n\nItems made or designed specifically to your choices cannot be returned unless there is a manufacturing defect or a difference from the agreed specification.\n\n## Defects and differences\n\nIf your item arrives defective or different from your order, contact us within [48] hours of receipt with clear photos and we will arrange an exchange or refund.\n\n## Delivery fees\n\n[Define who pays delivery fees for exchanges and returns.]\n\n## Refund method\n\nRefunds are made using the original payment method or an agreed method within [7] working days of receiving and inspecting the returned item.",
                ],
            ],
            [
                'slug' => 'cancellation-policy',
                'title' => ['ar' => 'سياسة الإلغاء', 'en' => 'Cancellation policy'],
                'body' => [
                    'ar' => "## قبل تأكيد الطلب\n\nيمكنك إلغاء الطلب مجانًا قبل تأكيده من فريقنا.\n\n## بعد التأكيد\n\n- المنتجات الجاهزة: يمكن الإلغاء قبل تسليم الطلب لجهة التوصيل.\n- المنتجات التي تُجهَّز حسب الطلب والتصاميم الخاصة: يمكن الإلغاء قبل بدء التجهيز. بعد بدء التجهيز يخضع الإلغاء لتقدير الإدارة، وقد لا يُسترد العربون [حدّدي السياسة].\n\n## بعد الشحن\n\nلا يمكن إلغاء الطلب بعد تسليمه لجهة التوصيل، ويمكن تطبيق سياسة الاستبدال والاسترجاع بعد الاستلام.\n\n## إلغاء من المتجر\n\nقد نلغي الطلب إذا تعذّر التواصل معك لتأكيده، أو إذا لم يُستكمل الدفع المطلوب خلال المهلة المحددة، أو إذا تعذّر توفير المنتج، ونبلغك بذلك ونعيد أي مبلغ مدفوع.",
                    'en' => "## Before confirmation\n\nYou can cancel free of charge before our team confirms the order.\n\n## After confirmation\n\n- Ready items: cancellation is possible before the order is handed to the courier.\n- Made-to-order and custom items: cancellation is possible before preparation starts. After that it is at the store’s discretion and the deposit may not be refundable [set the policy].\n\n## After shipping\n\nOrders cannot be cancelled once handed to the courier; the exchange and returns policy applies after receipt.\n\n## Cancellation by the store\n\nWe may cancel an order if we cannot reach you to confirm it, if the required payment is not completed within the stated time, or if the item cannot be provided. We will inform you and refund any amount paid.",
                ],
            ],
            [
                'slug' => 'privacy-policy',
                'title' => ['ar' => 'سياسة الخصوصية', 'en' => 'Privacy policy'],
                'body' => [
                    'ar' => "## البيانات التي نجمعها\n\nنجمع البيانات اللازمة لتنفيذ طلبك فقط: الاسم، رقم الهاتف وواتساب، العنوان وأقرب معلم، والموقع على الخريطة إن اخترتِ مشاركته، وتفاصيل الطلب، وإثبات الدفع عند التحويل.\n\n## كيف نستخدمها\n\n- لتأكيد الطلب وتجهيزه وتوصيله.\n- للتواصل معك بشأن طلبك ومواعيده.\n- لتحسين خدماتنا بشكل عام دون مشاركة بياناتك الشخصية.\n\n## مشاركة البيانات\n\nنشارك الاسم ورقم الهاتف والعنوان مع جهة التوصيل بالقدر اللازم لتسليم الطلب فقط. لا نبيع بياناتك لأي طرف.\n\n## حماية البيانات\n\nتُحفظ إثباتات الدفع والمرفقات في مساحة غير متاحة للعامة، ولا يطّلع عليها إلا المخوّلون من فريق العمل.\n\n## حقوقك\n\nيمكنك طلب الاطلاع على بياناتك أو تصحيحها أو حذفها عبر صفحة التواصل، مع مراعاة ما يلزم حفظه من سجلات الطلبات.",
                    'en' => "## Data we collect\n\nWe collect only what is needed to fulfil your order: name, phone and WhatsApp number, address and nearest landmark, map location if you choose to share it, order details, and payment proof for transfers.\n\n## How we use it\n\n- To confirm, prepare and deliver your order.\n- To contact you about your order and its dates.\n- To improve our service in general without sharing your personal data.\n\n## Sharing\n\nWe share your name, phone and address with the courier only as needed to deliver your order. We never sell your data.\n\n## Protection\n\nPayment proofs and attachments are stored in a non-public area and are accessible only to authorised staff.\n\n## Your rights\n\nYou can ask to view, correct or delete your data via the contact page, subject to records we must keep for orders.",
                ],
            ],
            [
                'slug' => 'terms',
                'title' => ['ar' => 'شروط الاستخدام', 'en' => 'Terms of use'],
                'body' => [
                    'ar' => "## الطلبات\n\nإرسال الطلب لا يعني قبوله؛ يُعد الطلب مؤكدًا بعد تأكيده من فريقنا. نحتفظ بحق رفض أو إلغاء الطلبات وفق سياسة الإلغاء.\n\n## الأسعار\n\nالأسعار المعروضة بعملة المتجر، وتُحسب رسوم التوصيل والخصومات عند إتمام الطلب. السعر المعتمد هو الظاهر في ملخص الطلب لحظة إرساله.\n\n## الصور والألوان\n\nنحرص على دقة الصور، وقد تختلف درجات الألوان قليلًا حسب الشاشة والإضاءة. معاينة «صمّمي شنطتك» توضيحية وقد تختلف عن المنتج النهائي.\n\n## المواعيد\n\nمواعيد التجهيز والتوصيل تقديرية، ونبلغك بأي تغيير.\n\n## التواصل\n\nلأي استفسار تواصلي معنا عبر صفحة التواصل.",
                    'en' => "## Orders\n\nPlacing an order does not mean it is accepted; an order is confirmed once our team confirms it. We may decline or cancel orders under the cancellation policy.\n\n## Prices\n\nPrices are shown in the store currency; delivery fees and discounts are calculated at checkout. The binding price is the one in the order summary when you submit it.\n\n## Photos and colours\n\nWe aim for accurate photos; colours may vary slightly by screen and lighting. The “Design your bag” preview is illustrative and may differ from the final product.\n\n## Dates\n\nPreparation and delivery dates are estimates, and we will tell you about any change.\n\n## Contact\n\nFor any question, reach us via the contact page.",
                ],
            ],
        ];
    }

    private function faqs(): array
    {
        return [
            [
                ['ar' => 'ما الفرق بين «جاهز» و«يُجهَّز حسب الطلب»؟', 'en' => 'What’s the difference between “Ready” and “Made to order”?'],
                ['ar' => 'المنتج الجاهز متوفر ويُسلَّم لجهة التوصيل خلال وقت قصير بعد تأكيد الطلب. أما المنتج الذي يُجهَّز حسب الطلب فيبدأ تجهيزه بعد التأكيد، ومدة تجهيزه موضحة في صفحة المنتج للون والمقاس الذي تختارينه.', 'en' => 'A ready item is in stock and is handed to the courier shortly after confirmation. A made-to-order item is prepared after confirmation; its preparation time is shown on the product page for the colour and size you choose.'],
            ],
            [
                ['ar' => 'هل مدة التجهيز تشمل التوصيل؟', 'en' => 'Does preparation time include delivery?'],
                ['ar' => 'لا. مدة التجهيز منفصلة عن مدة التوصيل. تظهر مدة التوصيل حسب منطقتك عند إتمام الطلب، والموعد الإجمالي تقديري ونؤكده لكِ بعد تأكيد الطلب.', 'en' => 'No. Preparation and delivery are separate. Delivery time for your area is shown at checkout, and the overall date is an estimate that we confirm after confirming your order.'],
            ],
            [
                ['ar' => 'هل أحتاج إلى إنشاء حساب للطلب؟', 'en' => 'Do I need an account to order?'],
                ['ar' => 'لا، يمكنك الطلب كزائرة باسمك ورقم هاتفك. الحساب اختياري ويسهّل متابعة طلباتك.', 'en' => 'No, you can order as a guest with your name and phone number. An account is optional and makes tracking orders easier.'],
            ],
            [
                ['ar' => 'ما طرق الدفع المتاحة؟', 'en' => 'Which payment methods are available?'],
                ['ar' => 'تختلف حسب منطقة التوصيل: الدفع عند الاستلام في المناطق التي تسمح به، أو التحويل البنكي/المحافظ المحلية مع رفع إثبات التحويل. تظهر الطرق المتاحة لمنطقتك عند إتمام الطلب.', 'en' => 'It depends on your delivery area: cash on delivery where available, or bank/local wallet transfer with an uploaded proof. The options for your area appear at checkout.'],
            ],
            [
                ['ar' => 'كيف أصمّم شنطتي؟', 'en' => 'How do I design my own bag?'],
                ['ar' => 'من صفحة «صمّمي شنطتك» اختاري الموديل ثم الألوان والأجزاء المتاحة له، وأضيفي ملاحظاتك. بعض التصاميم تُسعَّر مباشرة، وبعضها نراجعه ونرسل لك عرض سعر قبل البدء.', 'en' => 'On the “Design your bag” page choose a style, then the available colours and parts, and add your notes. Some designs are priced instantly; others are reviewed and we send you a quote before starting.'],
            ],
            [
                ['ar' => 'كيف أتابع طلبي؟', 'en' => 'How do I track my order?'],
                ['ar' => 'بعد إتمام الطلب تحصلين على رابط تتبع خاص بطلبك، ونبلغك بكل مرحلة: التأكيد، التجهيز، الشحن، والتسليم.', 'en' => 'After checkout you receive a private tracking link, and we update you at each stage: confirmation, preparation, shipping and delivery.'],
            ],
        ];
    }
}

{{-- Device push opt-in. $compact = true inside the bell (only shown while there is something to do). --}}
@php($compact = $compact ?? false)
<div x-data="pushPrompt" wire:ignore>
    <template x-if="state === 'disabled'">
        <div class="pf-push {{ $compact ? 'pf-push--compact' : '' }}">
            <i class="ti tabler-bell-plus"></i>
            <div class="flex-grow-1">
                <strong>فعّل الإشعارات على هذا الجهاز</strong>
                <small>تصلك مواعيد الامتحانات والمحتوى الجديد حتى والتطبيق مقفول.</small>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="enable()" :disabled="busy">تفعيل</button>
        </div>
    </template>
    <template x-if="state === 'needs-install'">
        <div class="pf-push {{ $compact ? 'pf-push--compact' : '' }}">
            <i class="ti tabler-device-mobile-down"></i>
            <div class="flex-grow-1">
                <strong>لاستقبال الإشعارات على الآيفون</strong>
                <small>ثبّت المنصة أولًا: زر المشاركة <i class="ti tabler-share-2"></i> ثم «إضافة إلى الشاشة الرئيسية»، وافتحها من الأيقونة.</small>
            </div>
        </div>
    </template>
    @unless($compact)
        <template x-if="state === 'enabled'">
            <div class="pf-push pf-push--ok">
                <i class="ti tabler-bell-check"></i>
                <div class="flex-grow-1">
                    <strong>الإشعارات مفعّلة على هذا الجهاز</strong>
                    <small>تقدر توقف أنواع معينة من الإعدادات بالأسفل.</small>
                </div>
                <button type="button" class="btn btn-label-secondary btn-sm" @click="disable()" :disabled="busy">إيقاف على هذا الجهاز</button>
            </div>
        </template>
        <template x-if="state === 'denied'">
            <div class="pf-push pf-push--warn">
                <i class="ti tabler-bell-x"></i>
                <div class="flex-grow-1">
                    <strong>الإشعارات محظورة من المتصفح</strong>
                    <small>افتح إعدادات الموقع (رمز القفل بجوار العنوان أو إعدادات التطبيق) واسمح بالإشعارات، ثم حدّث الصفحة.</small>
                </div>
            </div>
        </template>
        <template x-if="state === 'unsupported'">
            <div class="pf-push">
                <i class="ti tabler-info-circle"></i>
                <div class="flex-grow-1">
                    <strong>هذا المتصفح لا يدعم إشعارات الجهاز</strong>
                    <small>ستظل الإشعارات تظهر هنا داخل المنصة. للإشعارات على الموبايل استخدم كروم أو ثبّت التطبيق.</small>
                </div>
            </div>
        </template>
    @endunless
</div>

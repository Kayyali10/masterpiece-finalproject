<dialog id="donation-details-modal"
        aria-labelledby="donation-details-title"
        class="fixed inset-0 m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-section border border-border bg-surface p-0 text-heading shadow-2xl backdrop:bg-black/60">

    <div class="p-6 md:p-8">

        {{-- Modal Header --}}
        <div class="flex items-center justify-between gap-4">

            <h2 id="donation-details-title"
                class="text-xl font-bold">

                تفاصيل التبرع

            </h2>

            <form method="dialog">

                <button type="submit"
                        class="flex size-9 items-center justify-center rounded-lg bg-surface-hover text-muted hover:text-heading"
                        aria-label="إغلاق النافذة">

                    ✕

                </button>

            </form>

        </div>


        {{-- Loading --}}
        <div id="donation-details-loading"
             class="py-10 text-center text-sm text-muted"
             role="status">

            جارٍ تحميل تفاصيل التبرع...

        </div>


        {{-- Error --}}
        <p id="donation-details-error"
           class="py-8 text-center text-sm text-danger"
           role="alert"
           hidden>
        </p>


        {{-- Modal Content --}}
        <div id="donation-details-content"
             hidden>

            <div class="py-6 text-center">

                <div class="mx-auto flex size-16 items-center justify-center rounded-2xl bg-accent-soft text-secondary">

                    <i data-lucide="hand-heart"
                       class="size-8"></i>

                </div>

                <p id="donation-detail-amount"
                   class="mt-4 break-words text-3xl font-extrabold text-secondary">

                    —

                </p>

                <div id="donation-detail-status"
                     class="mt-2">
                </div>

            </div>


            {{-- Details --}}
            <dl class="divide-y divide-border rounded-xl border border-border px-4 text-sm">

                <div class="flex justify-between gap-4 py-4">

                    <dt class="shrink-0 text-muted">
                        رقم التبرع
                    </dt>

                    <dd id="donation-detail-id"
                        class="break-all font-semibold">

                        —

                    </dd>

                </div>

                <div class="flex justify-between gap-4 py-4">

                    <dt class="shrink-0 text-muted">
                        تاريخ التبرع
                    </dt>

                    <dd id="donation-detail-date"
                        class="font-semibold">

                        —

                    </dd>

                </div>

                <div class="flex justify-between gap-4 py-4">

                    <dt class="shrink-0 text-muted">
                        طريقة الدفع
                    </dt>

                    <dd id="donation-detail-method"
                        class="break-words font-semibold">

                        —

                    </dd>

                </div>

                <div class="flex justify-between gap-4 py-4">

                    <dt class="shrink-0 text-muted">
                        الرقم المرجعي
                    </dt>

                    <dd id="donation-detail-reference"
                        class="min-w-0 break-all font-semibold">

                        —

                    </dd>

                </div>

            </dl>

        </div>


        {{-- Close Button --}}
        <form method="dialog"
              class="mt-6">

            <button type="submit"
                    class="btn-secondary w-full">

                إغلاق

            </button>

        </form>

    </div>

</dialog>
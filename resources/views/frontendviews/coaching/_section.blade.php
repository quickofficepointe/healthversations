{{--
    Coaching packages section with the "Apply for Coaching" form.
    Used on the homepage and on /coaching. Needs $coachingPackages (active, with features).
--}}
@if($coachingPackages->isNotEmpty())
<section id="coaching" class="hv-coaching py-16 md:py-20 bg-gradient-to-b from-white to-[#F3F8EC] scroll-mt-20">
  <div class="container mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center max-w-3xl mx-auto mb-12">
      <p class="text-xs sm:text-sm font-semibold tracking-[0.25em] text-[#0A4040]/70 mb-4">NUTRITION &nbsp;|&nbsp; GUT HEALTH &nbsp;|&nbsp; FAT LOSS</p>
      <h2 class="hv-serif text-3xl md:text-4xl font-bold text-[#0A4040] leading-tight">Personalised Nutrition &amp; Lifestyle Coaching</h2>
      <div class="hv-swoosh mx-auto my-5"></div>
      <p class="text-lg text-gray-600 leading-relaxed">More than a meal plan. A personalised approach to sustainable fat loss, better gut health and lifelong wellness.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 lg:gap-6 xl:gap-8 max-w-md lg:max-w-none mx-auto items-stretch">
      @foreach($coachingPackages as $package)
        @php $popular = filled($package->badge); @endphp
        <article class="hv-card relative flex flex-col rounded-3xl bg-[#FBFAF6] shadow-lg overflow-hidden px-6 sm:px-8 pt-10 pb-12 {{ $popular ? 'ring-2 ring-[#7B1F7A] lg:-mt-4 lg:mb-4 shadow-2xl' : 'border border-gray-100' }}">
          <span class="hv-corner" aria-hidden="true"></span>

          <div class="text-center">
            @if($popular)
              <span class="inline-block bg-[#7B1F7A] text-white text-xs sm:text-sm font-bold tracking-wider uppercase px-5 py-1.5 rounded-full mb-4">{{ $package->badge }}</span>
            @endif
            <h3 class="hv-serif text-5xl font-bold text-[#0A4040] leading-none">{{ $package->package_name }}</h3>
            @if($package->subtitle)
              <p class="hv-serif italic text-3xl text-[#0A4040] mt-1">{{ $package->subtitle }}</p>
            @endif
            <div class="hv-swoosh mx-auto mt-4 mb-6"></div>

            <div class="inline-flex items-center gap-4 bg-[#E4EFCF] rounded-full px-6 py-3">
              <i class="far fa-calendar-check text-3xl text-[#0A4040]" aria-hidden="true"></i>
              <div class="text-left leading-tight">
                <div class="text-xl font-extrabold text-[#0A4040] uppercase">{{ $package->duration }}</div>
                @if($package->duration_note)
                  <div class="text-sm text-[#0A4040] uppercase tracking-wide">({{ $package->duration_note }})</div>
                @endif
              </div>
            </div>

            @if($package->description)
              <p class="text-gray-800 text-[1.05rem] leading-relaxed mt-6">{{ $package->description }}</p>
            @endif
          </div>

          @if($package->features->isNotEmpty())
            <hr class="border-0 h-px bg-gradient-to-r from-transparent via-[#93C754] to-transparent my-6">
            @if($package->features_heading)
              <p class="text-center text-sm font-bold tracking-[0.18em] uppercase text-[#0A4040] mb-4">{{ $package->features_heading }}</p>
            @endif
            <ul class="space-y-3 mb-8">
              @foreach($package->features as $feature)
                <li class="flex items-start gap-3 text-gray-800">
                  <span class="flex-shrink-0 mt-0.5 w-6 h-6 rounded-full bg-[#93C754] text-white flex items-center justify-center"><i class="fas fa-check text-xs" aria-hidden="true"></i></span>
                  <span>{{ $feature->feature }}</span>
                </li>
              @endforeach
            </ul>
          @endif

          @if($package->inclusion_list)
            <div class="rounded-2xl bg-white/80 border border-[#E4EFCF] px-5 py-4 mb-8">
              <p class="text-center text-sm font-bold tracking-[0.18em] uppercase text-[#0A4040] mb-3">What's included</p>
              <ul class="space-y-2 text-sm text-gray-700">
                @foreach($package->inclusion_list as $item)
                  <li class="flex items-start gap-2.5"><i class="fas fa-leaf text-[#93C754] mt-1 text-xs" aria-hidden="true"></i><span>{{ $item }}</span></li>
                @endforeach
              </ul>
            </div>
          @endif

          <div class="mt-auto text-center space-y-4 relative z-10">
            <div>
              <div class="bg-[#0A4040] text-white rounded-2xl py-3 px-6 text-3xl font-extrabold tracking-tight">KSh {{ number_format($package->price_kes) }}</div>
              @if($package->payment_note)
                <p class="mt-2 text-sm font-medium text-[#52823C]"><i class="fas fa-wallet mr-1" aria-hidden="true"></i>{{ $package->payment_note }}</p>
              @endif
            </div>
            @if($package->button_link)
              <a href="{{ $package->button_link }}" class="hv-apply-btn">{{ $package->button_text ?: 'Apply for Coaching' }} <span aria-hidden="true">&rarr;</span></a>
            @else
              <button type="button" class="hv-apply-btn" data-coaching-apply="{{ $package->id }}">{{ $package->button_text ?: 'Apply for Coaching' }} <span aria-hidden="true">&rarr;</span></button>
            @endif
          </div>
          <span class="hv-wave" aria-hidden="true"></span>
        </article>
      @endforeach
    </div>

    <p class="text-center text-sm text-gray-500 mt-10">Not sure which programme suits you? Apply for any of them and we'll help you choose.</p>
  </div>
</section>

<!-- Apply for Coaching modal -->
<div id="coachingApplyModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="coachingApplyTitle">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] overflow-y-auto">
    <div class="flex items-start justify-between p-6 pb-2">
      <div>
        <h3 id="coachingApplyTitle" class="hv-serif text-2xl font-bold text-[#0A4040]">Apply for Coaching</h3>
        <p class="text-sm text-gray-500 mt-1">Tell us about yourself and we'll get in touch within 2 working days.</p>
      </div>
      <button type="button" data-coaching-close class="text-gray-400 hover:text-gray-600 text-2xl leading-none" aria-label="Close">&times;</button>
    </div>
    <form id="coachingApplyForm" action="{{ route('coaching.apply') }}" method="POST" class="p-6 pt-4 space-y-4">
      @csrf
      <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
      <div>
        <label for="ca_package" class="block text-sm font-medium text-gray-700 mb-1">Programme</label>
        <select id="ca_package" name="coaching_package_id" required class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-[#93C754] focus:border-[#93C754]">
          @foreach($coachingPackages as $package)
            <option value="{{ $package->id }}">{{ $package->package_name }} {{ $package->subtitle }} · {{ $package->duration }} · KSh {{ number_format($package->price_kes) }}</option>
          @endforeach
        </select>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label for="ca_name" class="block text-sm font-medium text-gray-700 mb-1">Full name</label>
          <input id="ca_name" type="text" name="name" required maxlength="100" value="{{ auth()->user()->name ?? '' }}" class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-[#93C754] focus:border-[#93C754]">
        </div>
        <div>
          <label for="ca_phone" class="block text-sm font-medium text-gray-700 mb-1">Phone / WhatsApp</label>
          <input id="ca_phone" type="tel" name="phone" required maxlength="30" placeholder="07XX XXX XXX" class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-[#93C754] focus:border-[#93C754]">
        </div>
        <div>
          <label for="ca_email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
          <input id="ca_email" type="email" name="email" required maxlength="150" value="{{ auth()->user()->email ?? '' }}" class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-[#93C754] focus:border-[#93C754]">
        </div>
        <div>
          <label for="ca_country" class="block text-sm font-medium text-gray-700 mb-1">Country</label>
          <input id="ca_country" type="text" name="country" maxlength="100" value="Kenya" class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-[#93C754] focus:border-[#93C754]">
        </div>
      </div>
      <div>
        <label for="ca_goals" class="block text-sm font-medium text-gray-700 mb-1">What would you like to achieve?</label>
        <textarea id="ca_goals" name="goals" rows="4" required maxlength="2000" placeholder="e.g. lose 10 kg, stop bloating after meals, more energy..." class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-[#93C754] focus:border-[#93C754]"></textarea>
      </div>
      <fieldset>
        <legend class="block text-sm font-medium text-gray-700 mb-2">Best way to reach you</legend>
        <div class="flex flex-wrap gap-4 text-sm text-gray-700">
          @foreach(App\Models\CoachingApplication::CONTACT_METHODS as $value => $label)
            <label class="inline-flex items-center gap-2 cursor-pointer">
              <input type="radio" name="preferred_contact" value="{{ $value }}" {{ $loop->first ? 'checked' : '' }} class="text-[#7B1F7A] focus:ring-[#7B1F7A]"> {{ $label }}
            </label>
          @endforeach
        </div>
      </fieldset>
      <p id="coachingApplyError" class="hidden text-sm text-red-600"></p>
      <button type="submit" class="hv-apply-btn w-full">Send Application <span aria-hidden="true">&rarr;</span></button>
      <p class="text-xs text-gray-400 text-center">No payment now. We'll talk first to make sure the programme is right for you, and agree a payment plan that suits you.</p>
    </form>
  </div>
</div>

<style>
  .hv-serif { font-family: 'Lora', Georgia, 'Times New Roman', serif; }
  .hv-swoosh { width: 9rem; height: 6px; border-radius: 9999px; background: linear-gradient(90deg, transparent, #93C754 20%, #6FA83A 80%, transparent); transform: skewX(-20deg); }
  .hv-card .hv-corner { position: absolute; top: -40px; right: -40px; width: 110px; height: 110px; border-radius: 9999px; background: linear-gradient(135deg, #93C754, #6FA83A); opacity: .9; }
  .hv-card .hv-wave { position: absolute; left: 0; right: 0; bottom: 0; height: 26px; background: linear-gradient(90deg, #6FA83A, #B5DB7E); border-radius: 60% 60% 0 0 / 100% 100% 0 0; }
  .hv-apply-btn { display: inline-flex; width: 100%; align-items: center; justify-content: center; gap: .6rem; background: #7B1F7A; color: #fff; font-weight: 700; font-size: 1.15rem; padding: .9rem 1.5rem; border-radius: 9999px; transition: background-color .2s, transform .2s; }
  .hv-apply-btn:hover { background: #631862; transform: translateY(-1px); }
  .hv-apply-btn:focus-visible { outline: 3px solid #93C754; outline-offset: 2px; }
  .hv-apply-btn[disabled] { opacity: .6; cursor: wait; transform: none; }
</style>

<script>
(function () {
  const modal = document.getElementById('coachingApplyModal');
  const form = document.getElementById('coachingApplyForm');
  const errorBox = document.getElementById('coachingApplyError');
  if (!modal || !form) return;

  const open = (packageId) => {
    const select = form.elements['coaching_package_id'];
    const exists = packageId && [...select.options].some((o) => o.value === String(packageId));
    select.value = exists ? String(packageId) : select.options[0].value;
    errorBox.classList.add('hidden');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
    setTimeout(() => form.elements['name'].focus(), 50);
  };
  const close = () => {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
  };

  document.querySelectorAll('[data-coaching-apply]').forEach((btn) =>
    btn.addEventListener('click', () => open(btn.dataset.coachingApply)));
  modal.querySelectorAll('[data-coaching-close]').forEach((btn) => btn.addEventListener('click', close));
  modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) close(); });

  // Open straight away for links like /coaching?apply=2 or #apply
  const params = new URLSearchParams(location.search);
  if (params.has('apply')) open(params.get('apply'));

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const submit = form.querySelector('button[type="submit"]');
    submit.disabled = true;
    errorBox.classList.add('hidden');

    try {
      const res = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      const data = await res.json().catch(() => ({}));

      if (res.ok && data.success) {
        close();
        form.reset();
        if (window.Swal) {
          Swal.fire({ icon: 'success', title: 'Application sent', text: data.message, confirmButtonColor: '#7B1F7A' });
        } else {
          alert(data.message);
        }
        return;
      }

      const message = res.status === 429
        ? 'Too many attempts. Please wait a minute and try again.'
        : (data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Something went wrong. Please try again.'));
      errorBox.textContent = message;
      errorBox.classList.remove('hidden');
    } catch (err) {
      errorBox.textContent = 'Could not send your application. Please check your connection and try again.';
      errorBox.classList.remove('hidden');
    } finally {
      submit.disabled = false;
    }
  });
})();
</script>
@endif

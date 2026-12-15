@php
    $waPhone = preg_replace('/[^0-9]/', '', $settings['whatsapp_number'] ?? ($settings['local_business_phone'] ?? ($data->profile?->phone ?? '')));
    $waName = $settings['site_name'] ?? 'AmanProjects';
@endphp

@if(!empty($waPhone))
    <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode('Hi ' . $waName . '! I would like to discuss a project.') }}"
       target="_blank" rel="noopener noreferrer"
       class="tb-floating-whatsapp"
       aria-label="Chat on WhatsApp"
       title="Chat on WhatsApp">
        <i class="fa-brands fa-whatsapp"></i>
    </a>
@endif

<script lang="ts">
    let {
        class: className = '',
        ...rest
    }: {
        class?: string;
        [key: string]: unknown;
    } = $props();
</script>

<svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 40 40"
    class={className}
    role="img"
    aria-label="Strongbox"
    {...rest}
>
    <defs>
        <linearGradient
            id="strongbox-gradient"
            x1="5"
            y1="4"
            x2="35"
            y2="37"
            gradientUnits="userSpaceOnUse"
        >
            <stop stop-color="#6366f1" />
            <stop offset="0.52" stop-color="#4f46e5" />
            <stop offset="1" stop-color="#0891b2" />
        </linearGradient>
        <linearGradient
            id="strongbox-shine"
            x1="11"
            y1="8"
            x2="29"
            y2="34"
            gradientUnits="userSpaceOnUse"
        >
            <stop stop-color="white" stop-opacity="0.32" />
            <stop offset="1" stop-color="white" stop-opacity="0.06" />
        </linearGradient>
    </defs>

    <rect width="40" height="40" rx="10" fill="url(#strongbox-gradient)" />
    <path
        d="M8.25 9.75A2.75 2.75 0 0 1 11 7h18a2.75 2.75 0 0 1 2.75 2.75v20.5A2.75 2.75 0 0 1 29 33H11a2.75 2.75 0 0 1-2.75-2.75V9.75Z"
        fill="url(#strongbox-shine)"
        stroke="white"
        stroke-opacity="0.9"
        stroke-width="1.5"
    />
    <path
        d="M28.5 13.25h3.25M28.5 26.75h3.25"
        stroke="white"
        stroke-opacity="0.95"
        stroke-width="1.75"
        stroke-linecap="round"
    />
    <circle
        cx="18.5"
        cy="20"
        r="6.25"
        fill="#312e81"
        fill-opacity="0.28"
        stroke="white"
        stroke-width="1.6"
    />
    <path
        d="m14.08 15.58 2.05 2.05m4.74 4.74 2.05 2.05m0-8.84-2.05 2.05m-4.74 4.74-2.05 2.05"
        stroke="white"
        stroke-width="1.55"
        stroke-linecap="round"
    />
    <circle cx="18.5" cy="20" r="2.15" fill="white" />
    <circle cx="18.5" cy="20" r="0.8" fill="#4338ca" />
    <path
        d="M11.25 10.25h9"
        stroke="white"
        stroke-opacity="0.45"
        stroke-width="1.25"
        stroke-linecap="round"
    />
</svg>

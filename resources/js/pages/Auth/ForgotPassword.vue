<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AuthHeader from '@/components/AuthHeader.vue';
import AuthSplitLayout from '@/components/AuthSplitLayout.vue';
import { Button } from '@/components/ui/button';
import { Field, FieldDescription, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
</script>

<template>
    <Head title="Lupa Kata Sandi" />

    <AuthSplitLayout>
        <FieldGroup class="gap-2">
            <AuthHeader title="Lupa kata sandi?" description="Masukkan email Anda untuk menerima tautan reset" />
            <Field>
                <FieldLabel for="email">Email</FieldLabel>
                <Input id="email" type="email" placeholder="m@example.com" autocomplete="email" />
            </Field>
            <Field>
                <Button type="button">Kirim tautan reset</Button>
            </Field>
            <FieldDescription class="text-center"> Ingat kata sandi Anda? <a href="/">Kembali ke halaman masuk</a> </FieldDescription>
        </FieldGroup>
    </AuthSplitLayout>
</template>

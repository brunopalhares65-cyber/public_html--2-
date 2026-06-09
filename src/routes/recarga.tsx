import { motion } from "framer-motion";
import { useState } from "react";
import { Check, Lock } from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { fadeInUp } from "@/lib/animations";
import promoImage from "@/assets/tim-pre-xip-promo.png";

const rechargeValues = [15, 20, 25, 30, 40, 50, 75, 100];

export function RecargaPage() {
  const [phone, setPhone] = useState("");
  const [selectedValue, setSelectedValue] = useState<number | null>(null);
  const [step, setStep] = useState<"phone" | "value" | "payment">("phone");

  const formatPhone = (value: string) => {
    const digits = value.replace(/\D/g, "").slice(0, 11);
    if (digits.length <= 2) return `(${digits}`;
    if (digits.length <= 7) return `(${digits.slice(0, 2)}) ${digits.slice(2)}`;
    return `(${digits.slice(0, 2)}) ${digits.slice(2, 7)}-${digits.slice(7)}`;
  };

  const handlePhoneChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    setPhone(formatPhone(e.target.value));
  };

  const handleContinue = () => {
    const digits = phone.replace(/\D/g, "");
    if (digits.length < 10) {
      toast.error("Digite um número de telefone válido.");
      return;
    }
    if (step === "phone") setStep("value");
    else if (step === "value" && selectedValue) setStep("payment");
  };

  return (
    <main>
      <section className="tim-hero pt-20 md:pt-[5.5rem] pb-16 md:pb-20">
        <div className="section-container">
          <motion.div initial={{ opacity: 0, y: 30 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.6 }} className="max-w-2xl">
            <span className="tim-badge mb-4 inline-block">Recarga</span>
            <h1 className="text-4xl sm:text-5xl font-extrabold text-primary-foreground mb-6">Recarregue seu TIM</h1>
            <p className="text-lg text-primary-foreground/70">Recarga rápida e segura via PIX. Escolha o valor e recarregue em segundos.</p>
          </motion.div>
        </div>
      </section>

      <section className="py-16 md:py-20">
        <div className="section-container max-w-2xl">
          <motion.div initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeInUp} custom={0}>
            {/* Phone input */}
            <div className="tim-card mb-6">
              <h3 className="font-bold text-foreground mb-4 text-lg">Número do celular</h3>
              <Input
                placeholder="(11) 99999-0000"
                value={phone}
                onChange={handlePhoneChange}
                className="text-lg h-12"
                disabled={step !== "phone"}
              />
              {step === "phone" && (
                <Button className="mt-4 w-full" size="lg" onClick={handleContinue}>
                  Continuar
                </Button>
              )}
            </div>

            {/* Value selection */}
            {(step === "value" || step === "payment") && (
              <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className="tim-card mb-6">
                <h3 className="font-bold text-foreground mb-4 text-lg">Escolha o valor</h3>
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                  {rechargeValues.map((value) => (
                    <button
                      key={value}
                      onClick={() => { setSelectedValue(value); setStep("value"); }}
                      disabled={step === "payment"}
                      className={`relative p-4 rounded-xl border-2 transition-all text-center font-bold text-lg ${
                        selectedValue === value
                          ? "border-primary bg-primary/5 text-primary"
                          : "border-border hover:border-primary/50 text-foreground"
                      }`}
                    >
                      R$ {value}
                      {selectedValue === value && (
                        <Check className="absolute top-2 right-2 w-4 h-4 text-primary" />
                      )}
                    </button>
                  ))}
                </div>
                {step === "value" && selectedValue && (
                  <Button className="mt-4 w-full" size="lg" onClick={handleContinue}>
                    Pagar com PIX
                  </Button>
                )}
              </motion.div>
            )}

            {/* Payment / PIX */}
            {step === "payment" && selectedValue && (
              <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className="tim-card text-center">
                <h3 className="font-bold text-foreground mb-4 text-lg">Pagamento via PIX</h3>
                <div className="bg-muted rounded-xl p-6 mb-4 inline-block">
                  <div className="w-48 h-48 bg-foreground/10 rounded-lg flex items-center justify-center mx-auto">
                    <p className="text-muted-foreground text-sm">QR Code PIX</p>
                  </div>
                </div>

                <div className="border border-zinc-200/60 rounded-xl p-4 mb-4 mt-5 shadow-sm">
                  <div className="space-y-2.5">
                    <div className="flex justify-between items-center text-sm px-0.5">
                      <span className="text-muted-foreground font-medium">Número</span>
                      <span className="font-bold text-foreground">{phone}</span>
                    </div>
                    <div className="w-full h-px bg-zinc-200/60" />
                    <div className="flex justify-between items-center px-0.5">
                      <span className="text-muted-foreground font-medium text-sm">Valor</span>
                      <span className="font-black text-[#32BCAD] text-xl">R$ {selectedValue}</span>
                    </div>
                    <div className="w-full h-px bg-zinc-200/60" />
                    <div className="flex justify-between items-center text-sm px-0.5">
                      <span className="text-muted-foreground font-medium">Forma de pagamento</span>
                      <span className="font-bold text-foreground">PIX</span>
                    </div>
                  </div>
                </div>

                <div className="flex items-center justify-center gap-1.5 mb-1 text-emerald-600">
                  <Lock className="w-4 h-4" />
                  <span className="text-xs font-bold uppercase tracking-wide">Pagamento seguro</span>
                </div>
                <p className="text-center text-xs font-medium text-muted-foreground/80 mb-4">Ambiente 100% seguro.</p>
              </motion.div>
            )}
          </motion.div>

          {/* Promo image */}
          <motion.div initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeInUp} custom={2} className="mt-8">
            <img src={promoImage} alt="Promoção TIM Pré" className="w-full rounded-2xl shadow-lg" />
          </motion.div>
        </div>
      </section>
    </main>
  );
}


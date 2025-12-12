import { useState } from "react";
import SearchForm, { SearchData } from "./SearchForm";
import TourResults from "./TourResults";
import { Tour } from "./TourCard";
import heroImage from "@/assets/safari-hero.jpg";

// Results come from backend API; keep type for UI rendering

const HomePage = () => {
  const [searchResults, setSearchResults] = useState<Tour[]>([]);
  const [hasSearched, setHasSearched] = useState(false);
  const [isSearching, setIsSearching] = useState(false);

  const handleSearch = async (searchData: SearchData) => {
    setIsSearching(true);
    setHasSearched(true);
    try {
      const params = new URLSearchParams({
        destination: searchData.destination,
      });
      const res = await fetch(`/api/tours.php?${params.toString()}`);
      const data = await res.json();
      const stockImages = [
        'https://images.unsplash.com/photo-1543248939-ff40856f65d5?q=80&w=1400&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?q=80&w=1400&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1516426122078-c23e76319801?q=80&w=1400&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1543249301-3a4f5e3d4f3e?q=80&w=1400&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1508672019048-805c876b67e2?q=80&w=1400&auto=format&fit=crop'
      ];
      const tours: Tour[] = (data.tours || []).map((t: any) => ({
        id: String(t.id),
        company: t.company,
        title: t.title,
        destination: t.destination,
        duration: `${t.durationDays} days`,
        tourType: t.tourType,
        price: t.priceKes,
        rating: t.rating ?? 4.6,
        reviews: 0,
        image: t.image || stockImages[Math.floor(Math.random() * stockImages.length)] || heroImage,
        description: t.description ?? "",
        highlights: [],
      }));
      setSearchResults(tours);
    } catch (e) {
      setSearchResults([]);
    } finally {
      setIsSearching(false);
      document.getElementById('results')?.scrollIntoView({ behavior: 'smooth' });
    }
  };

  return (
    <div className="min-h-screen">
      {/* Hero Section */}
      <section 
        className="relative h-screen flex items-center justify-center bg-cover bg-center bg-no-repeat"
        style={{ backgroundImage: `url(${heroImage})` }}
      >
        <div className="absolute inset-0 bg-black/40" />
        
        <div className="relative z-10 container mx-auto px-4 text-center text-white">
          <h1 className="text-5xl md:text-7xl font-bold mb-6 drop-shadow-lg">
            Safari
            <span className="bg-gradient-to-r from-safari-orange to-safari-gold bg-clip-text text-transparent"> Dreams</span>
          </h1>
          <p className="text-xl md:text-2xl mb-12 max-w-2xl mx-auto drop-shadow-md">
            Discover Africa's most spectacular wildlife tours and safaris. Book your adventure with trusted tour operators.
          </p>
          
          <div className="max-w-6xl mx-auto">
            <SearchForm onSearch={handleSearch} />
          </div>
        </div>
      </section>

      {/* Features Section */}
      {!hasSearched && (
        <section className="py-20 bg-gradient-to-b from-background to-muted/30">
          <div className="container mx-auto px-4">
            <div className="text-center mb-16">
              <h2 className="text-4xl font-bold mb-4">Why Choose Safari Dreams?</h2>
              <p className="text-xl text-muted-foreground max-w-2xl mx-auto">
                We partner with the best tour operators to bring you unforgettable safari experiences
              </p>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
              <div className="text-center p-8 rounded-2xl bg-card shadow-lg hover:shadow-xl transition-shadow">
                <div className="w-16 h-16 bg-gradient-to-r from-primary to-accent rounded-full flex items-center justify-center mx-auto mb-6">
                  <span className="text-2xl">🦁</span>
                </div>
                <h3 className="text-xl font-bold mb-4">Expert Guides</h3>
                <p className="text-muted-foreground">Professional safari guides with years of experience and deep knowledge of African wildlife.</p>
              </div>

              <div className="text-center p-8 rounded-2xl bg-card shadow-lg hover:shadow-xl transition-shadow">
                <div className="w-16 h-16 bg-gradient-to-r from-primary to-accent rounded-full flex items-center justify-center mx-auto mb-6">
                  <span className="text-2xl">🏕️</span>
                </div>
                <h3 className="text-xl font-bold mb-4">Luxury Accommodation</h3>
                <p className="text-muted-foreground">Stay in carefully selected lodges and camps that offer comfort without compromising the wild experience.</p>
              </div>

              <div className="text-center p-8 rounded-2xl bg-card shadow-lg hover:shadow-xl transition-shadow">
                <div className="w-16 h-16 bg-gradient-to-r from-primary to-accent rounded-full flex items-center justify-center mx-auto mb-6">
                  <span className="text-2xl">🌍</span>
                </div>
                <h3 className="text-xl font-bold mb-4">Sustainable Tourism</h3>
                <p className="text-muted-foreground">We support conservation efforts and local communities through responsible tourism practices.</p>
              </div>
            </div>
          </div>
        </section>
      )}

      {/* Results Section */}
      {hasSearched && (
        <section id="results" className="py-20 bg-gradient-to-b from-background to-muted/30">
          <div className="container mx-auto px-4">
            <TourResults tours={searchResults} isSearching={isSearching} />
          </div>
        </section>
      )}
    </div>
  );
};

export default HomePage;
import { useState } from "react";
import { Button } from "@/components/ui/button";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Filter, SortAsc } from "lucide-react";
import TourCard, { Tour } from "./TourCard";
import { useToast } from "@/hooks/use-toast";

interface TourResultsProps {
  tours: Tour[];
  isSearching?: boolean;
}

const TourResults = ({ tours, isSearching = false }: TourResultsProps) => {
  const [sortBy, setSortBy] = useState<string>("recommended");
  const [filterType, setFilterType] = useState<string>("all");
  const { toast } = useToast();

  const filteredAndSortedTours = () => {
    let filtered = tours;

    // Filter by tour type
    if (filterType !== "all") {
      filtered = filtered.filter(tour => tour.tourType === filterType);
    }

    // Sort tours
    switch (sortBy) {
      case "price_low":
        filtered.sort((a, b) => a.price - b.price);
        break;
      case "price_high":
        filtered.sort((a, b) => b.price - a.price);
        break;
      case "rating":
        filtered.sort((a, b) => b.rating - a.rating);
        break;
      case "duration":
        filtered.sort((a, b) => parseInt(a.duration) - parseInt(b.duration));
        break;
      default:
        // Keep recommended order
        break;
    }

    return filtered;
  };

  const handleTourSelect = async (tour: Tour) => {
    try {
      // Check auth
      const meRes = await fetch('/api/auth.php?action=me');
      const me = await meRes.json();
      if (!me.authenticated) {
        toast({ title: 'Login required', description: 'Please log in to book.', duration: 4000 });
        return;
      }
      // Create booking
      const bookRes = await fetch('/api/bookings.php?action=create', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ tourId: Number(tour.id), numPeople: 1, phone: me.user?.phone || '' })
      });
      const book = await bookRes.json();
      if (!book.bookingId) {
        toast({ title: 'Booking failed', description: book.error || 'Try again', duration: 5000 });
        return;
      }
      // Trigger M-Pesa STK
      await fetch('/api/mpesa.php?action=stk_push', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ paymentId: book.paymentId, phone: me.user?.phone || '' })
      });
      toast({ title: 'STK Push sent', description: 'Check your phone to pay', duration: 6000 });
    } catch (e: any) {
      toast({ title: 'Error', description: e?.message || 'Unexpected error', duration: 5000 });
    }
  };

  if (isSearching) {
    return (
      <div className="flex items-center justify-center py-20">
        <div className="text-center">
          <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-primary mx-auto mb-4"></div>
          <p className="text-lg">Searching for amazing safari tours...</p>
        </div>
      </div>
    );
  }

  if (tours.length === 0) {
    return (
      <div className="text-center py-20">
        <h3 className="text-2xl font-bold mb-4">No tours found</h3>
        <p className="text-muted-foreground">Try adjusting your search criteria</p>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      {/* Results Header */}
      <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
          <h2 className="text-2xl font-bold">Available Tours</h2>
          <p className="text-muted-foreground">{filteredAndSortedTours().length} tour(s) found</p>
        </div>

        <div className="flex gap-3">
          <Select value={filterType} onValueChange={setFilterType}>
            <SelectTrigger className="w-[150px]">
              <Filter className="w-4 h-4 mr-2" />
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="all">All Tours</SelectItem>
              <SelectItem value="group">Group Tours</SelectItem>
              <SelectItem value="personal">Personal Tours</SelectItem>
            </SelectContent>
          </Select>

          <Select value={sortBy} onValueChange={setSortBy}>
            <SelectTrigger className="w-[150px]">
              <SortAsc className="w-4 h-4 mr-2" />
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="recommended">Recommended</SelectItem>
              <SelectItem value="price_low">Price: Low to High</SelectItem>
              <SelectItem value="price_high">Price: High to Low</SelectItem>
              <SelectItem value="rating">Highest Rated</SelectItem>
              <SelectItem value="duration">Duration</SelectItem>
            </SelectContent>
          </Select>
        </div>
      </div>

      {/* Tour Grid */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {filteredAndSortedTours().map((tour) => (
          <TourCard key={tour.id} tour={tour} onSelect={handleTourSelect} />
        ))}
      </div>
    </div>
  );
};

export default TourResults;
